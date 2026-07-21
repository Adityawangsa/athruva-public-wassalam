<?php

namespace Database\Seeders;

use App\Enums\MembershipStatusEnum;
use App\Enums\TransactionStatusEnum;
use App\Models\Member;
use App\Models\MembershipPackage;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::where('email', 'rifqi@email.com')->firstOrFail();
        $goldPackage = MembershipPackage::where('code', 'gold')->firstOrFail();

        // 1. Create Member
        $member = Member::updateOrCreate(
            ['user_id' => $user->id],
            [
                'full_name' => 'Rifqi Maulana Ishak',
                'sponsor_code' => null,
                'referral_code' => 'RIFQI' . strtoupper(Str::random(4)),
                'address' => 'JL. Soekarno Hatta No. 123',
                'province' => 'Jawa Timur',
                'city' => 'Malang',
                'postal_code' => '65141',
                'join_date' => now()->toDateString(),
            ]
        );

        // 2. Create Active Membership
        $member->memberships()->updateOrCreate(
            [
                'package_id' => $goldPackage->id,
                'status' => MembershipStatusEnum::ACTIVE,
            ],
            [
                'valid_until' => now()->addYear()->toDateString(),
                'auto_renewal' => true,
            ]
        );

        // 3. Create Transaction History
        $member->transactions()->updateOrCreate(
            ['transaction_id' => '#ALT-882190'],
            [
                'package_id' => $goldPackage->id,
                'product_name' => 'Upgrade ' . $goldPackage->name . ' Membership',
                'product_category' => 'Membership Subscription',
                'nominal' => $goldPackage->price,
                'currency' => 'IDR',
                'status' => TransactionStatusEnum::SUCCESS,
                'payment_method' => 'Virtual Account BCA',
                'invoice_number' => 'INV/' . now()->format('Y/m/') . '882190',
                'date' => now(),
            ]
        );
    }
}
