<?php

declare(strict_types=1);

namespace App\Services;

use App\Adapters\Midtrans\MidtransPayloadMapper;
use App\Adapters\Midtrans\MidtransSignatureVerifier;
use App\Enums\TransactionStatusEnum;
use App\Exceptions\InvalidSignatureException;
use App\Services\Payment\PaymentService;
use InvalidArgumentException;

readonly class WebhookService
{
    public function __construct(
        private MidtransSignatureVerifier $signatureVerifier,
        private MidtransPayloadMapper $payloadMapper,
        private PaymentService $paymentService
    ) {}

    /**
     * @throws InvalidSignatureException|InvalidArgumentException
     */
    public function processMidtransWebhook(array $payload, string $signatureHeader): void
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        
        // Midtrans mengirimkan signature_key di dalam payload
        $signature = $payload['signature_key'] ?? $signatureHeader;

        // 1. Signature Verification (Zero Trust)
        if (! $this->signatureVerifier->verify($orderId, $statusCode, $grossAmount, $signature)) {
            throw new InvalidSignatureException();
        }

        // 2. Payload Mapping to DTO (Anti-Corruption Layer)
        $webhookDto = $this->payloadMapper->map($payload);

        // 3. Route to Payment Domain
        match ($webhookDto->internalStatus) {
            TransactionStatusEnum::PAID => $this->paymentService->markAsPaid($webhookDto->transactionId),
            TransactionStatusEnum::FAILED => $this->paymentService->markAsFailed($webhookDto->transactionId, 'Payment failed via external gateway.'),
            TransactionStatusEnum::EXPIRED => $this->paymentService->markAsExpired($webhookDto->transactionId),
            default => null, // State transisi lain diabaikan atau ditangani secara manual
        };
    }
}
