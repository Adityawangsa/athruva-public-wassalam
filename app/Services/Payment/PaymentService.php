<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\TransactionStatusEnum;
use App\Models\Transaction;
use App\Events\Payment\PaymentExpired;
use App\Events\Payment\PaymentFailed;
use App\Events\Payment\PaymentSucceeded;
use DomainException;
use Illuminate\Support\Facades\DB;

readonly class PaymentService
{
    /**
     * @throws DomainException
     */
    public function markAsPaid(string $transactionId): Transaction
    {
        return DB::transaction(function () use ($transactionId) {
            /** @var Transaction $transaction */
            $transaction = Transaction::where('transaction_id', $transactionId)
                ->lockForUpdate() // Mencegah Race Condition (Pessimistic Locking)
                ->firstOrFail();

            // 1. Idempotency Check: Jika webhook "settlement" datang 2x, eksekusi kedua akan dihentikan dengan aman.
            if ($transaction->status === TransactionStatusEnum::PAID) {
                return $transaction;
            }

            // 2. Invalid Transition Check: Tolak jika transaksi sudah kedaluwarsa atau dibatalkan.
            if (!in_array($transaction->status, [TransactionStatusEnum::WAITING_PAYMENT, TransactionStatusEnum::VERIFYING])) {
                throw new DomainException("INVALID_TRANSITION: Tidak dapat mengubah transaksi berstatus {$transaction->status->value} menjadi lunas.");
            }

            // 3. Eksekusi Mutasi
            $transaction->update(['status' => TransactionStatusEnum::PAID->value]);

            PaymentSucceeded::dispatch($transaction);

            return $transaction;
        });
    }

    /**
     * @throws DomainException
     */
    public function markAsFailed(string $transactionId, ?string $reason = null): Transaction
    {
        return DB::transaction(function () use ($transactionId, $reason) {
            $transaction = Transaction::where('transaction_id', $transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            // 1. Idempotency Check
            if ($transaction->status === TransactionStatusEnum::FAILED) {
                return $transaction;
            }

            // 2. Invalid Transition Check
            if ($transaction->status === TransactionStatusEnum::PAID) {
                throw new DomainException("INVALID_TRANSITION: Tidak dapat menggagalkan transaksi yang sudah lunas.");
            }

            // 3. Eksekusi Mutasi
            $transaction->update([
                'status' => TransactionStatusEnum::FAILED->value,
                'notes' => $reason ?? $transaction->notes,
            ]);

            PaymentFailed::dispatch($transaction);

            return $transaction;
        });
    }

    /**
     * @throws DomainException
     */
    public function markAsExpired(string $transactionId): Transaction
    {
        return DB::transaction(function () use ($transactionId) {
            $transaction = Transaction::where('transaction_id', $transactionId)
                ->lockForUpdate()
                ->firstOrFail();

            // 1. Idempotency Check
            if ($transaction->status === TransactionStatusEnum::EXPIRED) {
                return $transaction;
            }

            // 2. Invalid Transition Check
            if ($transaction->status !== TransactionStatusEnum::WAITING_PAYMENT) {
                throw new DomainException("INVALID_TRANSITION: Hanya transaksi pending yang dapat kedaluwarsa.");
            }

            // 3. Eksekusi Mutasi
            $transaction->update(['status' => TransactionStatusEnum::EXPIRED->value]);

            PaymentExpired::dispatch($transaction);

            return $transaction;
        });
    }
}
