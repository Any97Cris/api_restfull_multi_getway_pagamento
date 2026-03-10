<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): string
    {
        $user = User::factory()->admin()->create();
        return $user->createToken('test')->plainTextToken;
    }

    private function actingAsUser(): string
    {
        $user = User::factory()->create();
        return $user->createToken('test')->plainTextToken;
    }

    public function test_admin_can_list_products(): void
    {
        Product::factory()->count(3)->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJsonCount(3);
    }

    public function test_user_role_cannot_list_products(): void
    {
        $token = $this->actingAsUser();

        $response = $this->withToken($token)->getJson('/api/products');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_cannot_list_products(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertStatus(401);
    }

    public function test_admin_can_create_product(): void
    {
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Test Product',
            'amount' => 9999,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['message', 'product' => ['id', 'name', 'amount']]);

        $this->assertDatabaseHas('products', ['name' => 'Test Product', 'amount' => 9999]);
    }

    public function test_product_creation_validates_required_fields(): void
    {
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/products', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'amount']);
    }

    public function test_product_amount_must_be_positive(): void
    {
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Test',
            'amount' => 0,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['amount']);
    }

    public function test_admin_can_update_product(): void
    {
        $product = Product::factory()->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->putJson("/api/products/{$product->id}", [
            'name' => 'Updated Name',
            'amount' => 4999,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('product.name', 'Updated Name');
    }

    public function test_admin_can_delete_product(): void
    {
        $product = Product::factory()->create();
        $token = $this->actingAsAdmin();

        $response = $this->withToken($token)->deleteJson("/api/products/{$product->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_finance_can_manage_products(): void
    {
        $user = User::factory()->finance()->create();
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/products', [
            'name' => 'Finance Product',
            'amount' => 1999,
        ]);

        $response->assertStatus(201);
    }
}
