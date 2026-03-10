<?php

namespace Tests\Feature;

use App\Models\Gateway;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GatewayTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): string
    {
        $user = User::factory()->admin()->create();
        return $user->createToken('test')->plainTextToken;
    }

    public function test_admin_can_list_gateways(): void
    {
        Gateway::factory()->gateway1()->create();
        Gateway::factory()->gateway2()->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->getJson('/api/gateways');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_non_admin_cannot_access_gateways(): void
    {
        $user = User::factory()->manager()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/gateways');

        $response->assertStatus(403);
    }

    public function test_admin_can_toggle_gateway(): void
    {
        $gateway = Gateway::factory()->gateway1()->create(['is_active' => true]);
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->patchJson("/api/gateways/{$gateway->id}/toggle");

        $response->assertStatus(200);
        $this->assertDatabaseHas('gateways', ['id' => $gateway->id, 'is_active' => false]);
    }

    public function test_admin_can_update_gateway_priority(): void
    {
        $gateway = Gateway::factory()->gateway1()->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->patchJson("/api/gateways/{$gateway->id}/priority", [
            'priority' => 5,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('gateways', ['id' => $gateway->id, 'priority' => 5]);
    }

    public function test_priority_must_be_positive_integer(): void
    {
        $gateway = Gateway::factory()->gateway1()->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->patchJson("/api/gateways/{$gateway->id}/priority", [
            'priority' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }
}
