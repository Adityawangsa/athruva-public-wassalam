<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\DTOs\PaymentGatewayResponseDTO;

interface PaymentGatewayInterface
{
    /**
     * Generate a payment URL from the external provider.
     */
    public function generatePaymentUrl(string $transactionId, float $amount, array $customerDetails): PaymentGatewayResponseDTO;
}
