<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\RegisterUserRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Knuckles\Scribe\Attributes\{Group, Response, ResponseFromFile, Subgroup, Unauthenticated};
use Spatie\Permission\Models\Role;

#[Group('Public', 'Endpoints that need no token.')]
#[Subgroup('Authentication')]
#[Unauthenticated]
class UserRegistrationController extends Controller
{
    use ApiResponse;

    /**
     * Register
     *
     * Creates an account with the `user` role and returns an API token.
     * Tokens expire after 24 hours.
     */
    #[ResponseFromFile('storage/responses/auth.register.json', 200)]
    #[Response('{"message": "Too Many Attempts."}', 429, 'More than 10 login or register requests in a minute from one IP.')]
    public function __invoke(RegisterUserRequest $request)
    {
        $inputs = $request->validated();

        $user = User::create([
            'name' => $inputs['name'],
            'email' => $inputs['email'],
            'password' => Hash::make($inputs['password']),
        ]);

        $userRole = Role::where('name', 'user')
            ->first();
        $user->assignRole($userRole);

        $token = $user->createToken($user->name)->plainTextToken;

        return $this->success(
            data: [
                'access_token' => $token,
                'user' => new UserResource($user),
            ],
            message: "User registered successfully!"
        );
    }
}

