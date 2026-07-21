<?php
declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'memberName' => $this->resource['memberName'],
            'memberTier' => $this->resource['memberTier'],
            'membershipStatus' => $this->resource['membershipStatus'],
            'daysRemaining' => $this->resource['daysRemaining'],
            'rewardPoints' => $this->resource['rewardPoints'],
            'totalReferrals' => $this->resource['totalReferrals'],
            'rewardsCollected' => $this->resource['rewardsCollected'],
            'pointMilestone' => $this->resource['pointMilestone'],
            'upcomingEvents' => $this->resource['upcomingEvents'],
            'recentActivity' => ActivityResource::collection($this->resource['recentActivity']),
        ];
    }
}
