<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Theater\{
    StoreTheaterRequest,
    UpdateTheaterRequest
};
use App\Http\Resources\Theater\TheaterResource;
use App\Models\Theater;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Admin', 'Endpoints for platform administrators. Requires a token from an account with the `admin` role.')]
#[Subgroup('Theaters')]
class TheaterController extends Controller
{
    use ApiResponse;

    /**
     * List theaters
     */
    public function index(): JsonResponse
    {
        $list = Theater::latest()->paginate(20);

        return $this->paginated(
            $list,
            "Theater list",
            resourceClass: TheaterResource::class
        );
    }

    /**
     * Add a theater
     */
    public function store(StoreTheaterRequest $request): JsonResponse
    {
        $theater = Theater::create($request->validated());
        return $this->created(new TheaterResource($theater), message: "Theater added successfully.");
    }

    /**
     * Get a theater
     */
    public function show(Theater $theater)
    {
        return $this->success(new TheaterResource($theater), message: "Theater details");
    }

    /**
     * Update a theater
     */
    public function update(UpdateTheaterRequest $request, Theater $theater): JsonResponse
    {
        $theater->update($request->validated());
        return $this->success(
            new TheaterResource($theater->fresh()),
            message: "Theater update successfully."
        );
    }

    /**
     * Delete a theater
     */
    public function destroy(Theater $theater): JsonResponse
    {
        $theater->delete();

        return $this->noContent("Theater deleted successfully.");
    }
}
