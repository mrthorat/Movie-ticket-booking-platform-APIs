<?php

namespace App\Services\Payment;

use App\Exceptions\Booking\BookingNotPayableException;
use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Payment;
use App\Models\ShowSeat;
use App\Services\BookingService;
use App\Services\Payment\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentService
{
    public function __construct(
        private PaymentGatewayInterface $gateway,
        private BookingService $bookingService
    ) {
    }

    /**
     * Initiate a payment: create a Razorpay order and record it.
     * Called when the user is ready to pay for a reserved booking.
     */
    public function initiate(Booking $booking): array
    {
        return DB::transaction(function () use ($booking) {

            $booking = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!in_array($booking->status, Booking::ACTIVE_STATUSES)) {
                throw new BookingNotPayableException($booking->code);
            }

            if ($booking->status === Booking::STATUS_PAYMENT_PENDING)
            {
                $payment = $booking->payments()
                    ->where('status', Payment::STATUS_INITIATED)
                    ->latest('id')
                    ->first();
                if (!$payment) {
                    throw new RuntimeException('No initiated payment found for booking: ' . $booking->id);
                }

                return [
                    'gateway_order_id' => $payment->gateway_order_id,
                    'amount' => (int) round($payment->amount * 100),
                    'currency' => $payment->currency,
                    'key_id' => config('razorpay.key_id'),
                    'booking_code' => $booking->code,
                ];
            }

            $order = $this->gateway->createOrder($booking);
    
            Payment::create([
                'booking_id' => $booking->id,
                'gateway' => 'razorpay',
                'gateway_order_id' => $order->id,
                'amount' => $booking->total_amount,
                'currency' => 'INR',
                'status' => Payment::STATUS_INITIATED,
            ]);
            
            $booking->update(['status' => Booking::STATUS_PAYMENT_PENDING]);

            return [
                'gateway_order_id' => $order?->id,
                'amount' => (int) round($order?->amount),
                'currency' => $order?->currency,
                'key_id' => config('razorpay.key_id'),
                'booking_code' => $booking->code,
            ];
        });
    }

    /**
     * Confirm a booking after the webhook arrives.
     *
     * This is called from WebhookController after signature verification.
     * It is idempotent — if called twice for the same payment, the
     * second call is a no-op. This handles Razorpay's at-least-once
     * webhook delivery guarantee.
     *
     * Docs: https://razorpay.com/docs/webhooks/
     */
    public function confirmFromWebhook(array $payload): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        if(!$paymentEntity){
            return;
        }

        DB::transaction(function () use ($paymentEntity) {

            $payment = Payment::where('gateway_order_id', $paymentEntity['order_id'])
                ->where('status', '!=', Payment::STATUS_CAPTURED)
                ->lockForUpdate()
                ->first();
            if(!$payment){
                Log::warning('Payment not found or already captured.', [
                    'gateway_order_id' => $paymentEntity['order_id'],
                ]);

                return;
            }

            $payment->update([
                'gateway_payment_id' => $paymentEntity['id'],
                'status' => Payment::STATUS_CAPTURED,
                'gateway_response' => $paymentEntity,
                'paid_at' => now(),
            ]);

            $booking = Booking::where('id', $payment->booking_id)
                ->whereIn('status', Booking::ACTIVE_STATUSES)
                ->lockForUpdate()
                ->first();

            if(!$booking){
                Log::critical('Captured payment for inactive booking: Refund required', [
                    'booking_id' => $payment->booking_id,
                    'gateway_order_id' => $paymentEntity['order_id'],
                ]);

                return;
            }

            $seatIds = $booking->bookingSeats()->pluck('show_seat_id');
            ShowSeat::whereIn('id', $seatIds)
                ->update([
                    'status' => ShowSeat::STATUS_BOOKED,
                    'locked_until' => null,
                ]);

            $booking->bookingSeats()->update([
                'status' => BookingSeat::STATUS_CONFIRMED
            ]);

            $booking->update([
                'status' => Booking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
            ]);
        });
    }

    /**
     * Handle a failed payment webhook: mark the payment failed and end the booking
     * as FAILED through BookingService::releaseHold. If the booking is no longer
     * active (expired, cancelled), its seats are left alone.
     */
    public function handleFailure(array $payload): void
    {
        $paymentEntity = $payload['payload']['payment']['entity'] ?? null;
        $gatewayOrderId = $paymentEntity['order_id'] ?? null;
        if(!$gatewayOrderId){
            return;
        }

        DB::transaction(function () use ($gatewayOrderId, $paymentEntity) {
            $payment = Payment::where('gateway_order_id', $gatewayOrderId)
                ->where('status', Payment::STATUS_INITIATED)
                ->lockForUpdate()
                ->first();

            if(!$payment){
                return;
            }

            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'gateway_response' => $paymentEntity,
            ]);

            $this->bookingService->releaseHold($payment->booking_id, Booking::STATUS_FAILED);
        });
    }
}
