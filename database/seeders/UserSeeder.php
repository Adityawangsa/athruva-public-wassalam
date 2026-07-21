<?php

namespace Database\Seeders;

use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create Admin User
        User::updateOrCreate(
            ['email' => 'admin@email.com'],
            [
                'username' => 'superadmin',
                'phone' => '081111111111',
                'password' => Hash::make('Password123'),
                'role' => 'admin',
                'status' => UserStatusEnum::ACTIVE,
                'email_verified_at' => now(),
            ]
        );

        // 2. Create Member User
        User::updateOrCreate(
            ['email' => 'rifqi@email.com'],
            [
                'username' => 'rifqi_ok',
                'phone' => '081234567890',
                'password' => Hash::make('Password123'),
                'role' => 'member',
                'status' => UserStatusEnum::ACTIVE,
                'email_verified_at' => now(),
            ]
        );
    }
}
