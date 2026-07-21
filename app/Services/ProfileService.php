<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    public function updateProfile(Member $member, array $data): Member
    {
        return DB::transaction(function () use ($member, $data) {
            // Update User credential if needed
            if (isset($data['email']) || isset($data['phoneNumber'])) {
                $member->user->update([
                    'email' => $data['email'] ?? $member->user->email,
                    'phone' => $data['phoneNumber'] ?? $member->user->phone,
                ]);
            }

            // Update Member
            $member->update([
                'province' => $data['province'] ?? $member->province,
                'city' => $data['city'] ?? $member->city,
                'address' => $data['fullAddress'] ?? $member->address,
                'postal_code' => $data['postalCode'] ?? $member->postal_code,
                'gender' => $data['gender'] ?? $member->gender,
                // fullName and nik are stripped by Request validation if verified
                'full_name' => $data['fullName'] ?? $member->full_name,
                'nik' => $data['nik'] ?? $member->nik,
            ]);

            return $member->fresh(['user', 'memberships.package']);
        });
    }
}
