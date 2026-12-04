<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @test
     * A basic feature test valid credentials.
     */
    public function a_user_can_login_with_valid_credentials(): void
    {
         // Arrange: create user in test DB
        User::factory()->create([
            'email' => 'admin@portal.me',
            'password' => Hash::make('Password@1'),
        ]);

        // Act: send login request
        $response = $this->postJson('api/login', [
            'email' => 'admin@portal.me', // remove space
            'password' => 'Password@1'
        ]);

        // Assert: check response
        $response->assertStatus(200)
                ->assertJsonStructure(['status']);
    }

    /**
     * @test
     * To check authorization
     */
    public function authenticated_user_can_access_protected_route()
    {
        Role::create(['name' => "admin", 'guard_name' => "web"]);

        $user = User::factory()->create([
            'email' => 'admin@portal.me',
            'password' => Hash::make('Password@1'),
        ]);
        $user->assignRole('admin');
        
        $this->actingAs($user, 'web')
            ->getJson('/api/v1/user')
            ->assertStatus(200)
            ->assertJsonStructure(['status', 'data']);
    }

    #[Test]
    public function login_is_rate_limited_after_ten_attempts(): void
    {
        $credentials = ['email' => 'nobody@portal.me', 'password' => 'wrong-password'];

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $this->postJson('api/login', $credentials)->assertStatus(422);
        }

        $this->postJson('api/login', $credentials)->assertStatus(429);
    }

    #[Test]
    public function an_api_token_expires_after_the_configured_lifetime(): void
    {
        $token = User::factory()->create()->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/v1/user')->assertOk();

        // The guard remembers the user from the first request; forget it.
        $this->app['auth']->forgetGuards();
        $this->travel(config('sanctum.expiration') + 1)->minutes();

        $this->withToken($token)->getJson('/api/v1/user')->assertUnauthorized();
    }
}
