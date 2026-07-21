<?php
declare(strict_types=1);
namespace App\Models;

use App\Enums\ActivityStatusEnum;
use App\Enums\ActivityTypeEnum;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = [
        'member_id', 'activity_type', 'title', 'description',
        'points_change', 'amount_idr', 'status', 'occurred_at'
    ];

    protected function casts(): array {
        return [
            'occurred_at' => 'datetime',
            'activity_type' => ActivityTypeEnum::class,
            'status' => ActivityStatusEnum::class,
        ];
    }
}
