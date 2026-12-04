<?php

namespace App\Http\Controllers;

use App\Http\Requests\MovieShow\{
    StoreMovieShowRequest,
    UpdateMovieShowRequest
};
use App\Http\Resources\MovieShow\MovieShowResource;
use App\Models\MovieShow;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;

class MovieShowController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the resource.
     */
    public function index(): JsonResponse
    {
        $list =  MovieShow::latest()
            ->paginate(20);

        return $this->paginated(
            paginator: $list,
            message: "Movie Shows list",
            resourceClass: MovieShowResource::class
        );
    }

    /**
     * Display the specified resource.
     */
    public function show(MovieShow $show): JsonResponse
    {
        return $this->success(
            data: new MovieShowResource($show),
            message: "Movie show details",
        );
    }
}
