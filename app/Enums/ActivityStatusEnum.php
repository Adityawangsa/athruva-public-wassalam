<?php
declare(strict_types=1);
namespace App\Enums;

enum ActivityStatusEnum: string
{
    case COMPLETED = 'completed';
    case PROCESSING = 'processing';
}
