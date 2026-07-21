<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TransactionStatusEnum;
use App\Enums\TransactionTypeEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'member_id', 'package_id', 'transaction_id', 'type', 
        'product_name', 'product_category', 'nominal', 'currency', 
        'status', 'payment_method', 'qris_image_url', 'expires_at', 
        'date', 'notes'
    ];

    protected function casts(): array
    {
        return [
            'type' => TransactionTypeEnum::class,
            'status' => TransactionStatusEnum::class,
            'nominal' => 'decimal:2',
            'expires_at' => 'datetime',
            'date' => 'datetime',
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

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class, 'order_id', 'transaction_id');
    }

    public function scopeWaitingPayment(Builder $query): Builder
    {
        return $query->where('status', TransactionStatusEnum::WAITING_PAYMENT->value);
    }
    
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', TransactionStatusEnum::PAID->value);
    }
}
