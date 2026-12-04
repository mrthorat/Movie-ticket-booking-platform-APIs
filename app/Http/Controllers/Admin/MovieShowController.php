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

class MovieShowController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of the resource.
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
     * Store a newly created resource in storage.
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
     * Display the specified resource.
     */
    public function show(MovieShow $show): JsonResponse
    {
        return $this->success(
            data: new MovieShowResource($show),
            message: "Movie show details",
        );
    }

    /**
     * Update the specified resource in storage.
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
     * Remove the specified resource from storage.
     */
    public function destroy(MovieShow $show): JsonResponse
    {
        $show->delete();

        return $this->noContent("Movie show deleted successfully!");
    }
}
