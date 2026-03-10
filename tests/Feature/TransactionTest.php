<?php

namespace Tests\Feature;

use App\Contracts\GatewayInterface;
use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;
use App\Models\Client;
use App\Models\Gateway;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private Gateway $gateway;
    private Product $product1;
    private Product $product2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gateway = Gateway::factory()->gateway1()->create();
        $this->product1 = Product::factory()->create(['amount' => 5000]);
        $this->product2 = Product::factory()->create(['amount' => 3000]);
    }

    private function mockGatewaySuccess(): void
    {
        $mock = Mockery::mock(GatewayManager::class);
        $mock->shouldReceive('charge')
            ->once()
            ->andReturn([
                'success' => true,
                'gateway' => $this->gateway,
                'result' => PaymentResult::success('ext-123'),
            ]);

        $this->app->instance(GatewayManager::class, $mock);
    }

    private function mockGatewayFailure(): void
    {
        $mock = Mockery::mock(GatewayManager::class);
        $mock->shouldReceive('charge')
            ->once()
            ->andReturn([
                'success' => false,
                'gateway' => null,
                'result' => PaymentResult::failure('All gateways failed.'),
            ]);

        $this->app->instance(GatewayManager::class, $mock);
    }

    private function validPurchasePayload(): array
    {
        return [
            'client' => [
                'name' => 'John Doe',
                'email' => 'john@example.com',
            ],
            'card' => [
                'number' => '5569000000006063',
                'cvv' => '010',
            ],
            'products' => [
                ['id' => $this->product1->id, 'quantity' => 2],
                ['id' => $this->product2->id, 'quantity' => 1],
            ],
        ];
    }

    public function test_purchase_creates_transaction_successfully(): void
    {
        $this->mockGatewaySuccess();

        $response = $this->postJson('/api/purchase', $this->validPurchasePayload());

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'transaction' => [
                    'id', 'client', 'gateway', 'external_id',
                    'status', 'amount', 'card_last_numbers', 'products',
                ],
            ]);

        // 2 * 5000 + 1 * 3000 = 13000
        $response->assertJsonPath('transaction.amount', 13000);
        $response->assertJsonPath('transaction.status', 'paid');
        $response->assertJsonPath('transaction.card_last_numbers', '6063');

        $this->assertDatabaseHas('clients', ['email' => 'john@example.com']);
        $this->assertDatabaseHas('transactions', ['amount' => 13000, 'status' => 'paid']);
    }

    public function test_purchase_returns_error_when_all_gateways_fail(): void
    {
        $this->mockGatewayFailure();

        $response = $this->postJson('/api/purchase', $this->validPurchasePayload());

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'error']);

        $this->assertDatabaseMissing('transactions', ['status' => 'paid']);
    }

    public function test_purchase_validates_required_fields(): void
    {
        $response = $this->postJson('/api/purchase', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['client', 'card', 'products']);
    }

    public function test_purchase_validates_card_number_length(): void
    {
        $response = $this->postJson('/api/purchase', [
            'client' => ['name' => 'John', 'email' => 'john@example.com'],
            'card' => ['number' => '123456', 'cvv' => '010'],
            'products' => [['id' => $this->product1->id, 'quantity' => 1]],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['card.number']);
    }

    public function test_purchase_validates_product_existence(): void
    {
        $response = $this->postJson('/api/purchase', [
            'client' => ['name' => 'John', 'email' => 'john@example.com'],
            'card' => ['number' => '5569000000006063', 'cvv' => '010'],
            'products' => [['id' => 99999, 'quantity' => 1]],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['products.0.id']);
    }

    public function test_purchase_reuses_existing_client(): void
    {
        $existingClient = Client::factory()->create(['email' => 'john@example.com']);
        $this->mockGatewaySuccess();

        $response = $this->postJson('/api/purchase', $this->validPurchasePayload());

        $response->assertStatus(201);
        $this->assertDatabaseCount('clients', 1);
    }

    public function test_authenticated_user_can_list_transactions(): void
    {
        Transaction::factory()
            ->for(Client::factory(), 'client')
            ->for($this->gateway, 'gateway')
            ->count(3)
            ->create();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson('/api/transactions');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_authenticated_user_can_view_transaction_detail(): void
    {
        $transaction = Transaction::factory()
            ->for(Client::factory(), 'client')
            ->for($this->gateway, 'gateway')
            ->create();

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->getJson("/api/transactions/{$transaction->id}");

        $response->assertStatus(200)
            ->assertJsonPath('id', $transaction->id);
    }

    public function test_finance_can_refund_transaction(): void
    {
        $transaction = Transaction::factory()
            ->for(Client::factory(), 'client')
            ->for($this->gateway, 'gateway')
            ->create(['status' => 'paid', 'external_id' => 'ext-123']);

        $mock = Mockery::mock(GatewayManager::class);
        $mock->shouldReceive('refund')
            ->once()
            ->with(Mockery::type(Gateway::class), 'ext-123')
            ->andReturn(true);
        $this->app->instance(GatewayManager::class, $mock);

        $user = User::factory()->finance()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson("/api/transactions/{$transaction->id}/refund");

        $response->assertStatus(200)
            ->assertJsonPath('transaction.status', 'refunded');

        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'status' => 'refunded']);
    }

    public function test_user_role_cannot_refund_transaction(): void
    {
        $transaction = Transaction::factory()
            ->for(Client::factory(), 'client')
            ->for($this->gateway, 'gateway')
            ->create(['status' => 'paid']);

        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson("/api/transactions/{$transaction->id}/refund");

        $response->assertStatus(403);
    }

    public function test_cannot_refund_already_refunded_transaction(): void
    {
        $transaction = Transaction::factory()
            ->for(Client::factory(), 'client')
            ->for($this->gateway, 'gateway')
            ->refunded()
            ->create();

        $user = User::factory()->finance()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson("/api/transactions/{$transaction->id}/refund");

        $response->assertStatus(422);
    }
}
