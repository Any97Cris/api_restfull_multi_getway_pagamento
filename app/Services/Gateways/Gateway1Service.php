<?php

namespace App\Services\Gateways;

use App\Contracts\GatewayInterface;
use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway1Service implements GatewayInterface
{
    private string $baseUrl;
    private string $email;
    private string $token;
    private ?string $bearerToken = null;

    public function __construct()
    {
        $this->baseUrl = config('gateways.gateway1.url');
        $this->email = config('gateways.gateway1.email');
        $this->token = config('gateways.gateway1.token');
    }

    public function getName(): string
    {
        return 'gateway1';
    }

    private function authenticate(): bool
    {
        try {
            $response = Http::post("{$this->baseUrl}/login", [
                'email' => $this->email,
                'token' => $this->token,
            ]);

            if ($response->successful()) {
                $this->bearerToken = $response->json('token');
                return true;
            }

            Log::warning('Gateway1 authentication failed', ['status' => $response->status()]);
            return false;
        } catch (\Exception $e) {
            Log::error('Gateway1 authentication exception', ['error' => $e->getMessage()]);
            return false;
        }
    }

    public function charge(PaymentData $data): PaymentResult
    {
        if (!$this->authenticate()) {
            return PaymentResult::failure('Gateway1 authentication failed.');
        }

        try {
            $response = Http::withToken($this->bearerToken)
                ->post("{$this->baseUrl}/transactions", [
                    'amount' => $data->amount,
                    'name' => $data->name,
                    'email' => $data->email,
                    'cardNumber' => $data->cardNumber,
                    'cvv' => $data->cvv,
                ]);

            if ($response->successful()) {
                $externalId = $response->json('id');
                return PaymentResult::success((string) $externalId);
            }

            $error = $response->json('message') ?? 'Gateway1 charge failed.';
            Log::warning('Gateway1 charge failed', ['status' => $response->status(), 'body' => $response->body()]);
            return PaymentResult::failure($error);
        } catch (\Exception $e) {
            Log::error('Gateway1 charge exception', ['error' => $e->getMessage()]);
            return PaymentResult::failure('Gateway1 connection error: ' . $e->getMessage());
        }
    }

    public function refund(string $externalId): bool
    {
        if (!$this->authenticate()) {
            return false;
        }

        try {
            $response = Http::withToken($this->bearerToken)
                ->post("{$this->baseUrl}/transactions/{$externalId}/charge_back");

            if ($response->successful()) {
                return true;
            }

            Log::warning('Gateway1 refund failed', ['status' => $response->status(), 'external_id' => $externalId]);
            return false;
        } catch (\Exception $e) {
            Log::error('Gateway1 refund exception', ['error' => $e->getMessage()]);
            return false;
        }
    }
}
