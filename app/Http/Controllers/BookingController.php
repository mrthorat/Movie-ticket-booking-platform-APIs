<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Http\Resources\Booking\BookingResource;
use App\Models\Booking;
use App\Services\BookingService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Response, ResponseFromFile, Subgroup};

#[Group('User')]
#[Subgroup('Bookings')]
class BookingController extends Controller
{
    use ApiResponse;

    public function __construct(
        private BookingService $service
    ) {}

    /**
     * List your bookings
     */
    public function index(): JsonResponse
    {
        $bookings = Booking::latest()
            ->where('user_id', auth()->id())
            ->paginate(20);

        return $this->success($bookings, message: 'Bookings list');
    }

    /**
     * Book seats
     *
     * Holds the seats for 15 minutes and creates a `reserved` booking. Start a
     * payment before the hold expires, or the seats are released.
     *
     * If two people book the same seat at the same moment, exactly one
     * succeeds; the other receives 409.
     */
    #[ResponseFromFile('storage/responses/booking.confirm.json', 200)]
    #[ResponseFromFile('storage/responses/booking.confirm.422.json', 422, description: 'A selected seat is already taken.')]
    #[Response('{"status": false, "message": "The selected seat(s) are not found.", "errors": null}', 409, 'Another booking took a seat at the same moment.')]
    public function store(StoreBookingRequest $request): JsonResponse
    {
        $this->authorize('create', Booking::class);

        $bookingDetails = $this->service->createBooking($request->validated());

        return $this->success(
            data: new BookingResource($bookingDetails),
            message: 'Show booked successfully!');
    }

    /**
     * Get a booking
     */
    #[ResponseFromFile('storage/responses/booking.confirm.json', 200, merge: ['message' => 'Booking details'])]
    public function show(Booking $booking): JsonResponse
    {
        $this->authorize('view', $booking);

        return $this->success(
            new BookingResource($booking),
            message: 'Booking details');
    }

    /**
     * Cancel a booking
     *
     * Releases the seats. A confirmed (paid) booking cannot be cancelled.
     */
    #[Response('{"status": false, "message": "Booking cannot be cancelled in its current state.", "errors": null}', 409, 'The booking is already confirmed, expired or failed.')]
    public function cancel(Booking $booking)
    {
        $this->authorize('delete', $booking);

        $released = $this->service->releaseHold($booking->id, Booking::STATUS_CANCELLED);
        if (! $released && $booking->fresh()->status !== Booking::STATUS_CANCELLED) {
            return $this->error(409, 'Booking cannot be cancelled in its current state.');
        }

        return $this->noContent('Booking cancelled successfully');
    }
}
