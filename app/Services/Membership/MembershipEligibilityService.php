<?php

declare(strict_types=1);

namespace App\Services\Membership;

use App\Enums\MembershipStatusEnum;
use App\Models\Member;
use App\Models\MembershipPackage;
use DomainException;

readonly class MembershipEligibilityService
{
    /**
     * @throws DomainException
     */
    public function validateForUpgrade(Member $member, MembershipPackage $targetPackage): void
    {
        $activeMembership = $member->memberships()
            ->where('status', MembershipStatusEnum::ACTIVE->value)
            ->first();

        if ($activeMembership && $targetPackage->level_number <= $activeMembership->package->level_number) {
            throw new DomainException('INVALID_TARGET_PLAN: Target plan must be higher than the current active plan.');
        }
    }

    /**
     * @throws DomainException
     */
    public function validateForRenewal(Member $member): MembershipPackage
    {
        $latestMembership = $member->memberships()->latest('id')->first();

        if (! $latestMembership) {
            throw new DomainException('NOT_FOUND: No existing membership found to renew. Please use upgrade or new registration.');
        }

        if ($latestMembership->status === MembershipStatusEnum::PENDING) {
            throw new DomainException('CONFLICT: You already have a pending membership request.');
        }
        
        // Aturan Invoice pending (ACTIVE_INVOICE_EXISTS) akan dicek di PaymentService pada Phase 3.4B

        return $latestMembership->package;
    }
}
