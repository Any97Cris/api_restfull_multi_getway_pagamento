<?php

namespace App\Services\Gateways;

use App\Contracts\GatewayInterface;
use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway2Service implements GatewayInterface
{
    private string $baseUrl;
    private string $authToken;
    private string $authSecret;

    public function __construct()
    {
        $this->baseUrl = config('gateways.gateway2.url');
        $this->authToken = config('gateways.gateway2.auth_token');
        $this->authSecret = config('gateways.gateway2.auth_secret');
    }

    public function getName(): string
    {
        return 'gateway2';
    }

    private function authenticatedRequest(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withHeaders([
            'Gateway-Auth-Token' => $this->authToken,
            'Gateway-Auth-Secret' => $this->authSecret,
        ]);
    }

    public function charge(PaymentData $data): PaymentResult
    {
        try {
            $response = $this->authenticatedRequest()
                ->post("{$this->baseUrl}/transacoes", [
                    'valor' => $data->amount,
                    'nome' => $data->name,
                    'email' => $data->email,
                    'numeroCartao' => $data->cardNumber,
                    'cvv' => $data->cvv,
                ]);

            if ($response->successful()) {
                $externalId = $response->json('id');
                return PaymentResult::success((string) $externalId);
            }

            $error = $response->json('message') ?? $response->json('erro') ?? 'Gateway2 charge failed.';
            Log::warning('Gateway2 charge failed', ['status' => $response->status(), 'body' => $response->body()]);
            return PaymentResult::failure($error);
        } catch (\Exception $e) {
            Log::error('Gateway2 charge exception', ['error' => $e->getMessage()]);
            return PaymentResult::failure('Gateway2 connection error: ' . $e->getMessage());
        }
    }

    public function refund(string $externalId): bool
    {
        try {
            $response = $this->authenticatedRequest()
                ->post("{$this->baseUrl}/transacoes/reembolso", [
                    'id' => $externalId,
                ]);

            if ($response->successful()) {
                return true;
            }

            Log::warning('Gateway2 refund failed', ['status' => $response->status(), 'external_id' => $externalId]);
            return false;
        } catch (\Exception $e) {
            Log::error('Gateway2 refund exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
