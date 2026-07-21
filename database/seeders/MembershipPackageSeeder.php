<?php

namespace Database\Seeders;

use App\Models\MembershipPackage;
use Illuminate\Database\Seeder;

class MembershipPackageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $packages = [
            [
                'code' => 'silver',
                'name' => 'Silver',
                'level_number' => 1,
                'required_points' => 0,
                'price' => 49000.00,
                'price_period' => '/bln',
                'description' => 'Cocok untuk pemula yang ingin mulai bereksplorasi',
                'features' => [
                    'Akses Komunitas Dasar',
                    '1x Bonus Poin Reward'
                ],
            ],
            [
                'code' => 'gold',
                'name' => 'Gold',
                'level_number' => 2,
                'required_points' => 3000,
                'price' => 99000.00,
                'price_period' => '/bln',
                'description' => 'Pilihan terpopuler dengan fitur lengkap untuk produktivitas.',
                'features' => [
                    'Semua Fitur Silver',
                    '2x Bonus Poin Reward',
                    'Akses Partner Premium'
                ],
            ],
            [
                'code' => 'platinum',
                'name' => 'Platinum',
                'level_number' => 3,
                'required_points' => 6000,
                'price' => 199000.00,
                'price_period' => '/bln',
                'description' => 'Eksklusivitas tanpa batas untuk layanan concierge 24/7.',
                'features' => [
                    'Semua Fitur Gold',
                    '3x Bonus Poin Reward',
                    'Concierge Pribadi 24/7'
                ],
            ],
        ];

        foreach ($packages as $package) {
            MembershipPackage::updateOrCreate(
                ['code' => $package['code']],
                $package
            );
        }
    }
}
