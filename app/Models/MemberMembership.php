<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MembershipStatusEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberMembership extends Model
{
    protected $fillable = [
        'member_id', 'package_id', 'status', 'valid_until', 'auto_renewal'
    ];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatusEnum::class,
            'valid_until' => 'date',
            'auto_renewal' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(MembershipPackage::class, 'package_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', MembershipStatusEnum::ACTIVE->value);
    }
}
