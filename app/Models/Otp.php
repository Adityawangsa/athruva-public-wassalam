<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    use HasFactory;

    /**
     * Menonaktifkan updated_at karena tabel OTP hanya mencatat waktu pembuatan
     */
    public const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'identifier', // V2: renamed from 'email'
        'code',
        'purpose',
        'attempts',
        'expires_at',
        'is_used',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'is_used' => 'boolean',
        ];
    }

    // Tidak ada relasi yang didefinisikan ke model User karena pencarian
    // dilakukan secara decoupled (berbasis string identifier) sesuai arsitektur.
}
