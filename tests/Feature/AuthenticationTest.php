<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test successful user registration.
     */
    public function test_user_can_register_successfully(): void
    {
        $payload = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'secret123',
            'role' => 'staff',
        ];

        $response = $this->postJson('/api/v1/register', $payload);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'success',
                     'message',
                     'data' => [
                         'user' => ['id', 'name', 'email', 'role'],
                         'token',
                     ],
                 ]);

        $this->assertDatabaseHas('users', [
            'email' => 'john@example.com',
            'role' => 'staff',
        ]);
    }

    /**
     * Test successful user login.
     */
    public function test_user_can_login_successfully(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => bcrypt('password'),
            'role' => 'manager',
        ]);

        $payload = [
            'email' => 'login@example.com',
            'password' => 'password',
        ];

        $response = $this->postJson('/api/v1/login', $payload);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'message',
                     'data' => [
                         'user' => ['id', 'name', 'email', 'role'],
                         'token',
                     ],
                 ]);
    }

    /**
     * Test profile retrieval.
     */
    public function test_authenticated_user_can_retrieve_profile(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/me');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'data' => [
                         'email' => $user->email,
                         'role' => $user->role,
                     ]
                 ]);
    }

    /**
     * Test user logout.
     */
    public function test_authenticated_user_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/logout');

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'User logged out successfully',
                 ]);
    }

    /**
     * Test successful password change.
     */
    public function test_user_can_change_password_successfully(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('old_password'),
        ]);

        $payload = [
            'current_password' => 'old_password',
            'new_password' => 'new_secret123',
            'new_password_confirmation' => 'new_secret123',
        ];

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/v1/change-password', $payload);

        $response->assertStatus(200)
                 ->assertJson([
                     'success' => true,
                     'message' => 'Password updated successfully.',
                 ]);
    }

    /**
     * Test password change fails with wrong current password.
     */
    public function test_user_cannot_change_password_with_incorrect_current_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('old_password'),
        ]);

        $payload = [
            'current_password' => 'wrong_password',
            'new_password' => 'new_secret123',
            'new_password_confirmation' => 'new_secret123',
        ];

        $response = $this->actingAs($user, 'sanctum')->putJson('/api/v1/change-password', $payload);

        $response->assertStatus(400)
                 ->assertJson([
                     'success' => false,
                     'message' => 'The current password you entered is incorrect.',
                 ]);
    }
}
