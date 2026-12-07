<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Knuckles\Scribe\Attributes\{Group, Response as ResponseExample, ResponseFromFile, Subgroup, Unauthenticated};

class AuthenticatedSessionController extends Controller
{
    use ApiResponse;

    /**
     * Log in
     *
     * Returns an API token. Send it as `Authorization: Bearer {token}`.
     * Tokens expire after 24 hours.
     */
    #[Group('Public')]
    #[Subgroup('Authentication')]
    #[Unauthenticated]
    #[ResponseFromFile('storage/responses/auth.login.json', 200)]
    #[ResponseExample('{"status": false, "message": "Invalid credentials. Please check your email and password.", "errors": null}', 422, 'Wrong password.')]
    #[ResponseExample('{"message": "Too Many Attempts."}', 429, 'More than 10 login or register requests in a minute from one IP.')]
    public function store(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        if (!Auth::attempt($credentials)) {
            return $this->error(422, "Invalid credentials. Please check your email and password.");
        }

        $user = User::where([
            'email' => $credentials['email'],
        ])->first();
        $token = $user->createToken($user->name)->plainTextToken;

        return $this->success(
            data:[
                'access_token' => $token,
                'user' => new UserResource($user),
            ],
            message: "User logged in successfully!",
        );
    }

    /**
     * Log out
     *
     * Revokes the token used for this request.
     */
    #[Group('All roles', 'Endpoints for any signed-in account, whatever its role.')]
    #[Subgroup('Account')]
    public function destroy(Request $request):JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->noContent("User Log out sucessfully!");
    }

    /**
     * Get your profile
     *
     * Returns the signed-in account and its roles.
     */
    #[Group('All roles')]
    #[Subgroup('Account')]
    public function loggedUser(): JsonResponse {
        return $this->success(
            data: new UserResource(auth()->user()),
            message: "I am in the zone!!!",
        );
    }
}
