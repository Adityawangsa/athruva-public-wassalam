<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MembershipStatusEnum;
use App\Models\Member;
use App\Models\MemberMembership;
use App\Models\MembershipPackage;
use App\Services\Membership\MembershipEligibilityService;
use Illuminate\Database\Eloquent\Collection;

readonly class MembershipService
{
    public function __construct(
        private MembershipEligibilityService $eligibilityService
    ) {}

    private function fetchActiveMembership(Member $member): ?MemberMembership
    {
        return $member->memberships()
            ->with('package')
            ->where('status', MembershipStatusEnum::ACTIVE)
            ->latest('id')
            ->first();
    }

    public function getActiveMembership(Member $member): ?array
    {
        $active = $this->fetchActiveMembership($member);

        if (! $active) {
            return null;
        }

        return [
            'plan_name' => $active->package->name,
            'status' => $active->status->value,
            'description' => $active->package->description,
            'valid_until' => $active->valid_until->toDateString(),
            'auto_renewal' => $active->auto_renewal,
            'level_number' => $active->package->level_number,
        ];
    }

    public function getPackages(Member $member): array
    {
        $activeMembership = $this->fetchActiveMembership($member);

        $currentLevel = $activeMembership ? $activeMembership->package->level_number : 0;
        $packages = MembershipPackage::orderBy('level_number', 'asc')->get();

        return $packages->map(function ($package) use ($currentLevel, $activeMembership) {
            $isCurrent = $activeMembership && $activeMembership->package_id === $package->id;
            
            $action = 'upgrade';
            if ($isCurrent) {
                $action = 'current';
            } elseif ($package->level_number < $currentLevel) {
                $action = 'downgrade';
            }

            return [
                'id' => $package->code,
                'name' => $package->name,
                'price' => (float) $package->price,
                'price_period' => $package->price_period,
                'description' => $package->description,
                'features' => $package->features,
                'is_current' => $isCurrent,
                'action' => $action,
            ];
        })->toArray();
    }

    public function getActivePlans(): Collection
    {
        return MembershipPackage::recommended()->get();
    }

    public function processUpgradeRequest(Member $member, int $targetPlanId): MembershipPackage
    {
        $targetPackage = MembershipPackage::findOrFail($targetPlanId);
        
        // 1. Delegasi ke Domain Rules
        $this->eligibilityService->validateForUpgrade($member, $targetPackage);

        // 2. Kembalikan data paket yang sudah tervalidasi. 
        // (Pembuatan Tagihan/Invoice diserahkan ke Phase 3.4B setelah fungsi ini sukses).
        return $targetPackage;
    }

    public function processRenewalRequest(Member $member): MembershipPackage
    {
        // 1. Delegasi ke Domain Rules
        $packageToRenew = $this->eligibilityService->validateForRenewal($member);

        // 2. Kembalikan paket untuk ditagihkan di Phase 3.4B
        return $packageToRenew;
    }
}
