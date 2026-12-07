<?php

namespace App\Http\Controllers;

use App\Services\Payment\Contracts\PaymentGatewayInterface;
use App\Services\Payment\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Knuckles\Scribe\Attributes\{Group, Header, Response as ResponseExample, Subgroup, Unauthenticated};

#[Group('Public')]
#[Subgroup('Webhooks')]
#[Unauthenticated]
class WebhookController extends Controller
{
    public function __construct(
        private PaymentGatewayInterface $gateway,
        private PaymentService $service,
    ) {
    }

    /**
     * Razorpay webhook
     *
     * Called by Razorpay, not by clients. Handles `payment.captured` (confirms
     * the booking) and `payment.failed` (releases its seats). This is the only
     * place a payment is confirmed. The body is Razorpay's raw event JSON,
     * verified with HMAC-SHA256 against the webhook secret.
     *
     * Duplicate deliveries are safe: an already-captured payment is skipped.
     */
    #[Header('X-Razorpay-Signature', 'HMAC-SHA256 hex digest of the raw request body')]
    #[ResponseExample(null, 204, 'Processed, or ignored because the event is unknown or already handled.')]
    #[ResponseExample('Invalid signature.', 400, 'The signature does not match the body.')]
    #[ResponseExample('Error processing webhook. Try again later.', 503, 'Temporary failure. Razorpay retries the delivery.')]
    public function __invoke(Request $request): Response
    {
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature');

        if (!$this->gateway->verifySignature($rawPayload, $signature)) {
            return response('Invalid signature.', 400);
        }

        $payload = json_decode($rawPayload, true);
        $event = $payload['event'] ?? null;

        try {
            match ($event) {
                'payment.captured' => $this->service->confirmFromWebhook($payload),
                'payment.failed' => $this->service->handleFailure($payload),
                default => null
            };
        } catch (\Throwable $th) {
            Log::error('Webhook processing error.', [
               'event' => $event,
               'error' => $th->getMessage()
            ]);

            return response('Error processing webhook. Try again later.', 503);
        }

        return response()->noContent();
    }
}
