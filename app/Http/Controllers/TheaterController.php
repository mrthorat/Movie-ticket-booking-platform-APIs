<?php

namespace App\Http\Controllers;

use App\Http\Resources\Theater\TheaterResource;
use App\Models\Theater;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\{Group, Subgroup};

#[Group('User', 'Endpoints for customers. Requires a token from an account with the `user` role.')]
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
     * Get a theater
     */
    public function show(Theater $theater)
    {
        return $this->success(new TheaterResource($theater), message: "Theater details");
    }
}
