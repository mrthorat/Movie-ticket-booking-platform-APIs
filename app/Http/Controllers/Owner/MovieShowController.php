<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\MovieShow\{
    StoreMovieShowRequest,
    UpdateMovieShowRequest
};
use App\Http\Resources\MovieShow\MovieShowResource;
use App\Models\{
    MovieShow,
    Screen,
    Theater,
};
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Owner')]
#[Subgroup('Movie shows')]
class MovieShowController extends Controller
{
    use ApiResponse;

    /**
     * List shows on a screen
     */
    public function index(Theater $theater, Screen $screen): JsonResponse
    {
        $this->authorize('viewAny',  [MovieShow::class, $theater]);

        $list =  $screen->shows()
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
    public function store(Theater $theater, Screen $screen, StoreMovieShowRequest $request): JsonResponse
    {
        $this->authorize('create', [MovieShow::class, $theater]);

        $movieShow = MovieShow::create($request->validated());
        return $this->success(
            data: new MovieShowResource($movieShow),
            message: "Movie show added successfully!",
        );
    }

    /**
     * Get a show
     */
    public function show(Theater $theater, Screen $screen, MovieShow $show): JsonResponse
    {
        $show->load('screen.theater');
        $this->authorize('view', $show);

        return $this->success(
            data: new MovieShowResource($show),
            message: "Movie show details",
        );
    }

    /**
     * Update a show
     */
    public function update(Theater $theater, Screen $screen, UpdateMovieShowRequest $request, MovieShow $show): JsonResponse
    {
        $show->load('screen.theater');
        $this->authorize('update', $show);

        $show->update($request->validated());
        return $this->success(
            data: new MovieShowResource($show->fresh()),
            message: "Movie details update successfully!",
        );
    }

    /**
     * Delete a show
     */
    public function destroy(Theater $theater, Screen $screen, MovieShow $show): JsonResponse
    {
        $show->load('screen.theater');
        $this->authorize('delete', $show);

        $show->delete();

        return $this->noContent("Movie show deleted successfully!");
    }
}
