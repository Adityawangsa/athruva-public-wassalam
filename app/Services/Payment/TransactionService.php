<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\TransactionStatusEnum;
use App\Models\Member;
use App\Models\Transaction;

readonly class TransactionService
{
    public function getActiveInvoice(Member $member): ?Transaction
    {
        return Transaction::where('member_id', $member->id)
            ->whereIn('status', [
                TransactionStatusEnum::WAITING_PAYMENT->value,
                TransactionStatusEnum::VERIFYING->value,
            ])
            ->where('expires_at', '>', now())
            ->first();
    }

    public function getByTransactionId(string $transactionId): Transaction
    {
        return Transaction::where('transaction_id', $transactionId)->firstOrFail();
    }
}
