<?php
declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'activityType' => $this->activity_type?->value,
            'title' => $this->title,
            'description' => $this->description,
            'pointsChange' => $this->points_change,
            'amountIdr' => $this->amount_idr ? (int) $this->amount_idr : null,
            'status' => $this->status?->value,
            'occurredAt' => $this->occurred_at->toIso8601String(),
        ];
    }
}
