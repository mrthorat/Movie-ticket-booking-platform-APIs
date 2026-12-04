<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MovieShow\{
    StoreMovieShowRequest,
    UpdateMovieShowRequest
};
use App\Http\Resources\MovieShow\MovieShowResource;
use App\Models\MovieShow;
use App\Models\Theater;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Admin')]
#[Subgroup('Movie shows')]
class MovieShowController extends Controller
{
    use ApiResponse;

    /**
     * List a theater's shows
     */
    public function index(Theater $theater): JsonResponse
    {
        $list =  $theater->shows()
            ->latest()
            ->paginate(20);

        return $this->paginated(
            paginator: $list,
            message: "Movie Shows list",
            resourceClass: MovieShowResource::class
        );
    }

    /**
     * Schedule a show
     *
     * Creates the show and fills its seat map from the screen's seats.
     */
    public function store(Theater $theater, StoreMovieShowRequest $request): JsonResponse
    {
        $movieShow = MovieShow::create($request->validated());
        return $this->success(
            data: new MovieShowResource($movieShow),
            message: "Movie show added successfully!",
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

    /**
     * Update a show
     */
    public function update(UpdateMovieShowRequest $request, MovieShow $show): JsonResponse
    {
        $show->update($request->validated());
        return $this->success(
            data: new MovieShowResource($show->fresh()),
            message: "Movie details update successfully!",
        );
    }

    /**
     * Delete a show
     */
    public function destroy(MovieShow $show): JsonResponse
    {
        $show->delete();

        return $this->noContent("Movie show deleted successfully!");
    }
}
