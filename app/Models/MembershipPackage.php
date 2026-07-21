<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MembershipPackage extends Model
{
    protected $fillable = [
        'code', 'name', 'level_number', 'required_points', 
        'price', 'price_period', 'duration_days', 
        'referral_bonus_percentage', 'is_recommended', 
        'description', 'features'
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'level_number' => 'integer',
            'required_points' => 'integer',
            'duration_days' => 'integer',
            'referral_bonus_percentage' => 'integer',
            'is_recommended' => 'boolean',
            'features' => 'array',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(MemberMembership::class, 'package_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'package_id');
    }

    public function scopeRecommended(Builder $query): Builder
    {
        return $query->where('is_recommended', true);
    }
}
