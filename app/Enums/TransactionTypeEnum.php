<?php
declare(strict_types=1);

namespace App\Enums;

enum TransactionTypeEnum: string
{
    case RENEWAL = 'renewal';
    case UPGRADE = 'upgrade';
    case NEW_REGISTRATION = 'new_registration';
}
