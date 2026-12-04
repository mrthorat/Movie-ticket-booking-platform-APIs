<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Screen\{
    StoreScreenRequest,
    UpdateScreenRequest
};
use App\Http\Resources\Screen\ScreenResource;
use App\Models\Screen;
use App\Models\Theater;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('Admin')]
#[Subgroup('Screens')]
class ScreenController extends Controller
{
    use ApiResponse;

    /**
     * List screens
     */
    public function index(Theater $theater): JsonResponse
    {
        $list = Screen::latest()
            ->without('theaters')
            ->when($theater->id, fn($query) => $query->where('theater_id', $theater->id))
            ->paginate(20);

        return $this->paginated(
            $list,
            resourceClass: ScreenResource::class
        );
    }

    /**
     * Add a screen
     */
    public function store(Theater $theater, StoreScreenRequest $request): JsonResponse
    {
        $inputs = $request->validated();
        $inputs['theater_id'] = $theater->id;
        $screen = Screen::create($inputs);
        return $this->success(new ScreenResource($screen), message:"New Screen is added.");
    }

    /**
     * Get a screen
     */
    public function show(Theater $theater, Screen $screen): JsonResponse
    {
        return $this->success(new ScreenResource($screen), message: "Screen details");
    }

    /**
     * Update a screen
     */
    public function update(UpdateScreenRequest $request, Theater $theater, Screen $screen): JsonResponse
    {
        $screen->update($request->validated());
        return $this->success(
            new ScreenResource($screen->fresh()),
            message:"Screen details are updated."
        );
    }

    /**
     * Delete a screen
     */
    public function destroy(Theater $theater, Screen $screen): JsonResponse
    {
        $screen->delete();

        return $this->noContent("Screen deleted successfully.");
    }
}
