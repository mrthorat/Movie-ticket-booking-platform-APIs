<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Theater\TheaterResource;
use App\Models\{
    Theater,
    User,
};
use App\Services\Theater\TheaterOwnerService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\{BodyParam, Group, Subgroup};

#[Group('Admin')]
#[Subgroup('Theater owners')]
class TheaterOwnerController extends Controller
{
    use ApiResponse;

    public function __construct(
        public TheaterOwnerService $service = new TheaterOwnerService(),
    )
    {
    }

    /**
     * List a theater's owners
     */
    public function index(Theater $theater)
    {
        $theaterOwner = $theater->load('owners');

        return $this->success(
            data:  new TheaterResource($theaterOwner),
            message: "Theater owner details"
        );
    }

    /**
     * Assign an owner
     */
    #[BodyParam('user_id', 'integer', 'ID of the user to assign as an owner of this theater.', example: 2)]
    public function store(Request $request, Theater $theater): JsonResponse
    {
        $this->service->assign($theater, $request->input('user_id'));
        return $this->success([], message: "Owner added to theater successfully!");
    }

    /**
     * Remove an owner
     */
    public function destroy(Theater $theater, User $user): JsonResponse
    {
        $this->service->revoke($theater, $user->id);
        return $this->noContent(message: "Owner removed from the theater");
    }
}
