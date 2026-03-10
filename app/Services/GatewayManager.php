<?php

namespace App\Services;

use App\Contracts\GatewayInterface;
use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;
use App\Models\Gateway;
use App\Services\Gateways\Gateway1Service;
use App\Services\Gateways\Gateway2Service;
use Illuminate\Support\Facades\Log;

class GatewayManager
{
    private array $drivers = [
        'gateway1' => Gateway1Service::class,
        'gateway2' => Gateway2Service::class,
    ];

    public function charge(PaymentData $data): array
    {
        $gateways = Gateway::active()->ordered()->get();

        if ($gateways->isEmpty()) {
            return [
                'success' => false,
                'gateway' => null,
                'result' => PaymentResult::failure('No active payment gateways available.'),
            ];
        }

        foreach ($gateways as $gateway) {
            $driver = $this->resolveDriver($gateway->name);

            if (!$driver) {
                Log::warning("No driver found for gateway: {$gateway->name}");
                continue;
            }

            Log::info("Attempting charge with gateway: {$gateway->name}");
            $result = $driver->charge($data);

            if ($result->success) {
                Log::info("Charge successful with gateway: {$gateway->name}", ['external_id' => $result->externalId]);
                return [
                    'success' => true,
                    'gateway' => $gateway,
                    'result' => $result,
                ];
            }

            Log::warning("Charge failed with gateway: {$gateway->name}", ['error' => $result->errorMessage]);
        }

        return [
            'success' => false,
            'gateway' => null,
            'result' => PaymentResult::failure('All payment gateways failed to process the transaction.'),
        ];
    }

    public function refund(Gateway $gateway, string $externalId): bool
    {
        $driver = $this->resolveDriver($gateway->name);

        if (!$driver) {
            Log::error("No driver found for gateway: {$gateway->name}");
            return false;
        }

        return $driver->refund($externalId);
    }

    private function resolveDriver(string $name): ?GatewayInterface
    {
        $class = $this->drivers[$name] ?? null;

        if (!$class) {
            return null;
        }

        return app($class);
    }
}
