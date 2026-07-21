<?php
declare(strict_types=1);

namespace App\Services;

use App\Enums\MembershipStatusEnum;
use App\Models\Member;

readonly class DashboardService
{
    public function getSummary(Member $member): array
    {
        // Load relationships heavily to prevent N+1 queries. Read-Only approach.
        $member->loadMissing([
            'memberships' => fn($q) => $q->where('status', MembershipStatusEnum::ACTIVE->value)->latest()->limit(1),
            'memberships.package',
            'pointLedgers',
            'referralEntries',
            'activityLogs' => fn($q) => $q->latest('occurred_at')->limit(5),
            'redemptions'
        ]);

        $activeMembership = $member->memberships->first();
        $daysRemaining = $activeMembership ? now()->diffInDays($activeMembership->valid_until, false) : 0;
        
        $totalPoints = (int) $member->pointLedgers->sum('amount');
        $nextTierPoints = 5000; // Hardcoded fallback or fetched from MembershipPackage rules

        return [
            'memberName' => explode(' ', (string)$member->full_name)[0] ?? $member->full_name,
            'memberTier' => $activeMembership?->package->name ?? 'None',
            'membershipStatus' => $activeMembership?->status->value ?? 'expired',
            'daysRemaining' => max(0, (int) $daysRemaining),
            'rewardPoints' => max(0, $totalPoints),
            'totalReferrals' => $member->referralEntries->count(),
            'rewardsCollected' => $member->redemptions->count(),
            'pointMilestone' => [
                'pointsToNextTier' => max(0, $nextTierPoints - $totalPoints),
                'nextTierName' => 'Gold' // Domain logic extrapolation
            ],
            'upcomingEvents' => [], // To be integrated with Learning Module later
            'recentActivity' => $member->activityLogs
        ];
    }
}
