<?php

namespace App\Http\Controllers;

use App\Http\Resources\MovieShowSeatResource;
use App\Models\MovieShow;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SeatController extends Controller
{
    use ApiResponse;

    public function index(MovieShow $movieShow): JsonResponse
    {
        return $this->success(
            data: MovieShowSeatResource::collection(
                $movieShow->seats()
                ->orderBy('row')
                ->orderBy('number')
                ->without('movieShow')
            ),
            message: "Show's seat"
        );
    }
}
