<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

readonly class ActivityService
{
    public function getActivityHistory(Member $member, array $filters): array
    {
        $query = $member->activityLogs()->latest('occurred_at');

        // Category filtering
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $types = match ($filters['category']) {
                'membership' => ['membership_activated', 'membership_upgrade'],
                'payments' => ['payment_uploaded'],
                'referral' => ['referral_success'],
                'points' => ['daily_login_reward', 'reward_redemption', 'quiz_completed'],
                default => []
            };
            
            if (!empty($types)) {
                $query->whereIn('activity_type', $types);
            }
        }

        // Date range filtering
        if (!empty($filters['dateRange']) && $filters['dateRange'] === 'last_30_days') {
            $query->where('occurred_at', '>=', Carbon::now()->subDays(30));
        }

        $limit = (int) ($filters['limit'] ?? 20);
        
        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($limit, ['*'], 'page', (int)($filters['page'] ?? 1));

        // Generate Summary
        $summary = [
            'totalActivities' => $paginator->total(),
            'pointsEarned' => (int) $member->pointLedgers()->where('amount', '>', 0)->sum('amount'),
            'totalPayments' => $member->transactions()->where('status', 'paid')->count(),
            'totalRedeemed' => $member->redemptions()->count(),
        ];

        return [
            'summary' => $summary,
            'data' => $paginator->items(),
            'pagination' => [
                'page' => $paginator->currentPage(),
                'limit' => $paginator->perPage(),
                'totalItems' => $paginator->total(),
                'totalPages' => $paginator->lastPage(),
            ]
        ];
    }
}
