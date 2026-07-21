<?php

declare(strict_types=1);

namespace App\DTOs;

readonly class PaymentGatewayResponseDTO
{
    public function __construct(
        public string $paymentUrl,
        public string $providerReferenceId,
        public ?string $token = null
    ) {}
}
