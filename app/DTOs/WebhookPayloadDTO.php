<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\TransactionStatusEnum;

readonly class WebhookPayloadDTO
{
    public function __construct(
        public string $transactionId,
        public TransactionStatusEnum $internalStatus,
        public float $grossAmount,
        public string $paymentType,
        public array $rawPayload
    ) {}
}
