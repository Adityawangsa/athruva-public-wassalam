<?php

declare(strict_types=1);

namespace App\Adapters\Midtrans;

use App\DTOs\PaymentGatewayResponseDTO;
use App\Interfaces\PaymentGatewayInterface;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransAdapter implements PaymentGatewayInterface
{
    private string $baseUrl;
    private string $serverKey;

    public function __construct()
    {
        $isProduction = Config::get('services.midtrans.is_production', false);
        $this->baseUrl = $isProduction 
            ? 'https://app.midtrans.com/snap/v1/transactions' 
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
            
        $this->serverKey = Config::get('services.midtrans.server_key');
    }

    public function generatePaymentUrl(string $transactionId, float $amount, array $customerDetails): PaymentGatewayResponseDTO
    {
        $payload = [
            'transaction_details' => [
                'order_id' => $transactionId,
                'gross_amount' => (int) $amount,
            ],
            'customer_details' => $customerDetails,
        ];

        $response = Http::withBasicAuth($this->serverKey, '')
            ->timeout(10)
            ->post($this->baseUrl, $payload);

        if ($response->failed()) {
            // Let the application handle the specific gateway exception
            throw new RuntimeException('Failed to generate payment URL from Midtrans: ' . $response->body());
        }

        $data = $response->json();

        return new PaymentGatewayResponseDTO(
            paymentUrl: $data['redirect_url'],
            providerReferenceId: $data['token'] ?? $transactionId,
            token: $data['token'] ?? null
        );
    }
}
