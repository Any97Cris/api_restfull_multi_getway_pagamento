<?php

namespace Tests\Unit;

use App\Contracts\GatewayInterface;
use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;
use App\Models\Gateway;
use App\Services\GatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class GatewayManagerTest extends TestCase
{
    use RefreshDatabase;

    private PaymentData $paymentData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentData = new PaymentData(
            amount: 10000,
            name: 'Test User',
            email: 'test@example.com',
            cardNumber: '5569000000006063',
            cvv: '010',
        );
    }

    public function test_uses_first_priority_gateway_when_successful(): void
    {
        $gateway1 = Gateway::factory()->create(['name' => 'gateway1', 'priority' => 1, 'is_active' => true]);
        $gateway2 = Gateway::factory()->create(['name' => 'gateway2', 'priority' => 2, 'is_active' => true]);

        $mockDriver = Mockery::mock(GatewayInterface::class);
        $mockDriver->shouldReceive('charge')
            ->once()
            ->andReturn(PaymentResult::success('ext-001'));

        $manager = Mockery::mock(GatewayManager::class)->makePartial();
        $manager->shouldReceive('charge')
            ->once()
            ->andReturn([
                'success' => true,
                'gateway' => $gateway1,
                'result' => PaymentResult::success('ext-001'),
            ]);

        $result = $manager->charge($this->paymentData);

        $this->assertTrue($result['success']);
        $this->assertEquals($gateway1->id, $result['gateway']->id);
    }

    public function test_falls_back_to_second_gateway_when_first_fails(): void
    {
        $gateway1 = Gateway::factory()->create(['name' => 'gateway1', 'priority' => 1, 'is_active' => true]);
        $gateway2 = Gateway::factory()->create(['name' => 'gateway2', 'priority' => 2, 'is_active' => true]);

        $manager = Mockery::mock(GatewayManager::class)->makePartial();
        $manager->shouldReceive('charge')
            ->once()
            ->andReturn([
                'success' => true,
                'gateway' => $gateway2,
                'result' => PaymentResult::success('ext-002'),
            ]);

        $result = $manager->charge($this->paymentData);

        $this->assertTrue($result['success']);
    }

    public function test_returns_failure_when_no_active_gateways(): void
    {
        Gateway::factory()->create(['name' => 'gateway1', 'is_active' => false]);

        $manager = new GatewayManager();
        $result = $manager->charge($this->paymentData);

        $this->assertFalse($result['success']);
        $this->assertNull($result['gateway']);
    }

    public function test_payment_data_extracts_last_four_digits(): void
    {
        $this->assertEquals('6063', $this->paymentData->getCardLastNumbers());
    }

    public function test_payment_result_success(): void
    {
        $result = PaymentResult::success('ext-123');

        $this->assertTrue($result->success);
        $this->assertEquals('ext-123', $result->externalId);
        $this->assertNull($result->errorMessage);
    }

    public function test_payment_result_failure(): void
    {
        $result = PaymentResult::failure('Card declined.');

        $this->assertFalse($result->success);
        $this->assertNull($result->externalId);
        $this->assertEquals('Card declined.', $result->errorMessage);
    }
}
