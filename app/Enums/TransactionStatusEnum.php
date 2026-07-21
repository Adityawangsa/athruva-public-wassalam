<?php
declare(strict_types=1);

namespace App\Enums;

enum TransactionStatusEnum: string
{
    case WAITING_PAYMENT = 'waiting_payment';
    case VERIFYING = 'verifying';
    case PAID = 'paid';
    case EXPIRED = 'expired';
    case FAILED = 'failed';
}
