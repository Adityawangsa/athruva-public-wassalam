<?php

declare(strict_types=1);

namespace App\Services\Membership;

use App\Enums\MembershipStatusEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Member;
use App\Models\MemberMembership;
use App\Models\MembershipPackage;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

readonly class MembershipActivationService
{
    /**
     * Wajib menggunakan DB::transaction karena mengubah state historis dan aktif sekaligus.
     */
    public function activate(Member $member, MembershipPackage $package, TransactionTypeEnum $type): MemberMembership
    {
        return DB::transaction(function () use ($member, $package, $type) {
            $latestMembership = $member->memberships()->latest('id')->first();
            $now = Carbon::now();

            // Kalkulasi Valid Until
            $validUntil = $now->copy()->addDays($package->duration_days);

            if ($type === TransactionTypeEnum::RENEWAL && $latestMembership) {
                $baseDate = ($latestMembership->valid_until && $latestMembership->valid_until->isFuture()) 
                            ? $latestMembership->valid_until 
                            : $now;
                
                $validUntil = $baseDate->copy()->addDays($package->duration_days);
            }

            // Jika upgrade, nonaktifkan (expire) paket sebelumnya untuk mencegah tumpang tindih
            if ($type === TransactionTypeEnum::UPGRADE && $latestMembership && $latestMembership->status === MembershipStatusEnum::ACTIVE) {
                $latestMembership->update(['status' => MembershipStatusEnum::EXPIRED]);
            }

            // Buat atau perbarui membership record
            $activeMembership = $member->memberships()->create([
                'package_id' => $package->id,
                'status' => MembershipStatusEnum::ACTIVE,
                'valid_until' => $validUntil,
                'auto_renewal' => true,
            ]);

            // Persiapan Trigger Event:
            // event(new MembershipActivated($member, $activeMembership));

            return $activeMembership;
        });
    }
}
