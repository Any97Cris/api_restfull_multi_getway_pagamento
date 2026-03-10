<?php

namespace App\Contracts;

use App\DTOs\PaymentData;
use App\DTOs\PaymentResult;

interface GatewayInterface
{
    public function charge(PaymentData $data): PaymentResult;

    public function refund(string $externalId): bool;

    public function getName(): string;
}
