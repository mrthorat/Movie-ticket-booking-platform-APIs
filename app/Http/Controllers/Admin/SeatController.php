<?php

namespace App\Http\Controllers\Admin;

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

#[Group('Admin')]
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
        return $this->success(
            data: SeatResource::collection($screen->seats()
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
        return $this->success(new SeatResource($seat), message: "Seat details");
    }

    /**
     * Update a seat
     */
    public function update(UpdateSeatRequest $request, Theater $theater, Screen $screen, Seat $seat)
    {
        // dd($request->validated());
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
        $seat->delete();
        return $this->noContent("Seat deleted successfully!");
    }
}
