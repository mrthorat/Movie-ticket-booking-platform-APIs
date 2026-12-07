<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\{
    Theater,
    Screen,
    Seat
};
use App\Http\Requests\Seat\{
    StoreSeatRequest,
    UpdateSeatRequest,
};
use App\Http\Resources\Seat\SeatResource;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Owner')]
#[Subgroup('Seats')]
class SeatController extends Controller
{
    use ApiResponse;

    /**
     * List seats
     *
     * The physical seats of a screen, ordered by row and number.
     */
    public function index(Theater $theater, Screen $screen): JsonResponse
    {
        $this->authorize('viewAny', [Seat::class, $theater]);

        return $this->success(
            data: SeatResource::collection(
                $screen->seats()
                ->orderBy('row')
                ->orderBy('number')
                ->without('screen')
                ->get()
            ),
            message: "Seats for screen"
        );
    }
 
    /**
     * Add seats
     *
     * Adds several seats to a screen in one request.
     */
    public function store(StoreSeatRequest $request, Theater $theater, Screen $screen): JsonResponse
    {
        $this->authorize('create', [Seat::class, $theater]);

        $now = now();
        $seats = collect($request->validated('seats'))
            ->map(fn ($seat) => [
                ...$seat,
                'screen_id' => $screen->id,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->toArray();

        Seat::insert($seats);

        return $this->success(
            data: [],
            message: count($seats) . " seats created for screen.",
            statusCode: 201
        );
    }

    /**
     * Get a seat
     */
    public function show(Theater $theater, Screen $screen, Seat $seat): JsonResponse
    {
        $seat = Seat::with('screen.theater')->findOrFail($seat->id);
        $this->authorize('view', $seat);

        return $this->success(new SeatResource($seat), message: "Seat details");
    }

    /**
     * Update a seat
     */
    public function update(UpdateSeatRequest $request, Theater $theater, Screen $screen, Seat $seat): JsonResponse
    {
        $seat = Seat::with('screen.theater')->findOrFail($seat->id);
        $this->authorize('update', $seat);

        $seat->update($request->validated());
        $seat->refresh();

        return $this->success(
            new SeatResource($seat),
            message: "Seat details updated successfully!"
        );
    }

    /**
     * Delete a seat
     */
    public function destroy(Theater $theater, Screen $screen, Seat $seat): JsonResponse
    {
        $seat = Seat::with('screen.theater')->findOrFail($seat->id);
        $this->authorize('delete', $seat);

        $seat->delete();
        return $this->noContent("Seat deleted successfully!");
    }
}
