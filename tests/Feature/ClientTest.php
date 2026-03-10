<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Gateway;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_clients(): void
    {
        Client::factory()->count(3)->create();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/clients');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_unauthenticated_user_cannot_list_clients(): void
    {
        $response = $this->getJson('/api/clients');

        $response->assertStatus(401);
    }

    public function test_authenticated_user_can_view_client_with_transactions(): void
    {
        $gateway = Gateway::factory()->gateway1()->create();
        $client = Client::factory()->create();
        Transaction::factory()
            ->for($client, 'client')
            ->for($gateway, 'gateway')
            ->count(2)
            ->create();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/clients/{$client->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id', 'name', 'email', 'created_at', 'transactions',
            ])
            ->assertJsonCount(2, 'transactions');
    }

    public function test_returns_404_for_nonexistent_client(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/clients/99999');

        $response->assertStatus(404);
    }
}
