<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GenderEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'nik', // New V2
        'full_name',
        'gender', // New V2
        'date_of_birth', // New V2
        'sponsor_code',
        'referral_code',
        'address',
        'province',
        'city',
        'postal_code',
        'photo_url',
        'is_verified', // New V2
        'join_date',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'join_date' => 'date',
            'date_of_birth' => 'date',
            'is_verified' => 'boolean',
            'gender' => GenderEnum::class,
        ];
    }

    /**
     * Relasi Inverse One-to-One ke tabel users
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relasi One-to-Many ke riwayat paket langganan
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(MemberMembership::class);
    }

    /**
     * Relasi One-to-Many ke riwayat transaksi
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function pointLedgers(): HasMany
    {
        return $this->hasMany(PointLedger::class);
    }

    public function referralEntries(): HasMany
    {
        return $this->hasMany(ReferralEntry::class);
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(Redemption::class);
    }
}
