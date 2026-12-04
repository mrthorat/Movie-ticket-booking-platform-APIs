<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Theater\{
    UpdateTheaterRequest
};
use App\Http\Resources\Theater\TheaterResource;
use App\Models\Theater;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Owner', 'Endpoints for theater owners. Requires a token from an account with the `owner` role. Owners can manage only the theaters assigned to them.')]
#[Subgroup('Theaters')]
class TheaterController extends Controller
{
    use ApiResponse;

    /**
     * List your theaters
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Theater::class);
        
        $list = auth()->user()
            ->theater()
            ->paginate(20);

        return $this->paginated(
            $list,
            "Theater list",
            resourceClass: TheaterResource::class
        );
    }

    /**
     * Get a theater
     */
    public function show(Theater $theater)
    {
        $this->authorize('view', $theater);

        return $this->success(new TheaterResource($theater), message: "Theater details");
    }

    /**
     * Update a theater
     */
    public function update(UpdateTheaterRequest $request, Theater $theater): JsonResponse
    {
        $this->authorize('update', $theater);

        $theater->update($request->validated());

        return $this->success(
            new TheaterResource($theater->fresh()),
            message: "Theater update successfully."
        );
    }
}
