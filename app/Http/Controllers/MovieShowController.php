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
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('User')]
#[Subgroup('Shows')]
class MovieShowController extends Controller
{
    use ApiResponse;

    /**
     * List shows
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
     * Get a show
     */
    public function show(MovieShow $show): JsonResponse
    {
        return $this->success(
            data: new MovieShowResource($show),
            message: "Movie show details",
        );
    }
}
