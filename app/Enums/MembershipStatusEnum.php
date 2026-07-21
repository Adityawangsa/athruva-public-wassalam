<?php
declare(strict_types=1);

namespace App\Enums;

enum MembershipStatusEnum: string
{
    case ACTIVE = 'active';
    case PENDING = 'pending';
    case EXPIRED = 'expired';
}
