<?php

declare(strict_types=1);

namespace App\Services\Payment;

use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Member;
use App\Models\MembershipPackage;
use App\Models\Transaction;
use App\Events\Payment\PaymentPending;
use Illuminate\Support\Str;

readonly class InvoiceService
{
    public function generateInvoice(
        Member $member, 
        MembershipPackage $package, 
        TransactionTypeEnum $type
    ): Transaction {
        $transactionId = 'TRX-' . time() . '-' . strtoupper(Str::random(6));

        $transaction = Transaction::create([
            'member_id' => $member->id,
            'package_id' => $package->id,
            'transaction_id' => $transactionId,
            'type' => $type,
            'product_name' => "Altruva - {$package->name} Membership",
            'product_category' => 'Membership',
            'nominal' => $package->price, // Di masa depan, Prorata calculation disisipkan di sini
            'currency' => 'IDR',
            'status' => TransactionStatusEnum::WAITING_PAYMENT,
            'expires_at' => now()->addHours(24),
            'date' => now(),
        ]);

        PaymentPending::dispatch($transaction);

        return $transaction;
    }
}
