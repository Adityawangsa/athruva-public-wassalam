<?php

declare(strict_types=1);

namespace App\Adapters\Midtrans;

use App\DTOs\WebhookPayloadDTO;
use App\Enums\TransactionStatusEnum;
use InvalidArgumentException;

class MidtransPayloadMapper
{
    /**
     * Maps Midtrans specific status to Internal TransactionStatusEnum.
     */
    public function map(array $payload): WebhookPayloadDTO
    {
        if (!isset($payload['order_id'], $payload['transaction_status'], $payload['gross_amount'])) {
            throw new InvalidArgumentException('Missing required payload fields.');
        }

        return new WebhookPayloadDTO(
            transactionId: $payload['order_id'],
            internalStatus: $this->mapStatus($payload['transaction_status'], $payload['fraud_status'] ?? null),
            grossAmount: (float) $payload['gross_amount'],
            paymentType: $payload['payment_type'] ?? 'unknown',
            rawPayload: $payload
        );
    }

    private function mapStatus(string $midtransStatus, ?string $fraudStatus): TransactionStatusEnum
    {
        return match ($midtransStatus) {
            'settlement', 'capture' => ($fraudStatus === 'challenge') 
                ? TransactionStatusEnum::VERIFYING 
                : TransactionStatusEnum::PAID,
            'pending' => TransactionStatusEnum::WAITING_PAYMENT,
            'deny', 'cancel', 'failure' => TransactionStatusEnum::FAILED,
            'expire' => TransactionStatusEnum::EXPIRED,
            default => TransactionStatusEnum::FAILED, // Fail-safe default
        };
    }
}
