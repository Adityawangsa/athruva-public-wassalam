<?php
declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\MembershipStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $activeMembership = $this->memberships
            ->where('status', MembershipStatusEnum::ACTIVE)
            ->first();

        return [
            'fullName' => $this->full_name,
            'nik' => $this->nik,
            'phoneNumber' => $this->user->phone,
            'email' => $this->user->email,
            'province' => $this->province,
            'city' => $this->city,
            'fullAddress' => $this->address,
            'postalCode' => $this->postal_code,
            'dateOfBirth' => $this->date_of_birth?->format('Y-m-d'),
            'gender' => $this->gender?->value,
            'currentTier' => $activeMembership?->package->name ?? 'None',
            'membershipExpiry' => $activeMembership?->valid_until?->format('Y-m-d'),
        ];
    }
}
