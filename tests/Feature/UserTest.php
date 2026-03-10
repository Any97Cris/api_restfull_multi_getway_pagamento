<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): array
    {
        $user = User::factory()->admin()->create();
        return [$user, $user->createToken('test')->plainTextToken];
    }

    private function actingAsManager(): string
    {
        $user = User::factory()->manager()->create();
        return $user->createToken('test')->plainTextToken;
    }

    public function test_admin_can_list_users(): void
    {
        User::factory()->count(3)->create();
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->getJson('/api/users');

        $response->assertStatus(200);
    }

    public function test_manager_can_list_users(): void
    {
        $token = $this->actingAsManager();

        $response = $this->withToken($token)->getJson('/api/users');

        $response->assertStatus(200);
    }

    public function test_finance_cannot_list_users(): void
    {
        $user = User::factory()->finance()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_create_user(): void
    {
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'Password@123',
            'role' => 'user',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['message', 'user' => ['id', 'name', 'email', 'role']]);
    }

    public function test_user_creation_validates_unique_email(): void
    {
        $existingUser = User::factory()->create(['email' => 'existing@example.com']);
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'existing@example.com',
            'password' => 'Password@123',
            'role' => 'user',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_creation_validates_role(): void
    {
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/users', [
            'name' => 'New User',
            'email' => 'newuser@example.com',
            'password' => 'Password@123',
            'role' => 'superuser',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_admin_can_delete_user(): void
    {
        $userToDelete = User::factory()->create();
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->deleteJson("/api/users/{$userToDelete->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('users', ['id' => $userToDelete->id]);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        [$admin, $token] = $this->actingAsAdmin();

        $response = $this->withToken($token)->deleteJson("/api/users/{$admin->id}");

        $response->assertStatus(422);
    }
}
