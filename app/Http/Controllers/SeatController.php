<?php

namespace App\Http\Controllers;

use App\Http\Resources\MovieShowSeatResource;
use App\Models\MovieShow;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('User')]
#[Subgroup('Seats')]
class SeatController extends Controller
{
    use ApiResponse;

    /**
     * Get the seat map
     *
     * Every seat for the show with its current status and price, ordered by
     * row and number.
     */
    public function index(MovieShow $show): JsonResponse
    {
        // row and number live on the physical seat, not on show_seats.
        $seats = $show->seats()
            ->join('seats', 'seats.id', '=', 'show_seats.seat_id')
            ->orderBy('seats.row')
            ->orderBy('seats.number')
            ->select('show_seats.*')
            ->with('seat')
            ->get();

        return $this->success(
            data: MovieShowSeatResource::collection($seats),
            message: "Show's seat"
        );
    }
}
