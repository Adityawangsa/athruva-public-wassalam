<?php
declare(strict_types=1);
namespace App\Http\Resources;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'member_id' => 'MBR-' . str_pad((string)$this->id, 9, '0', STR_PAD_LEFT),
            'full_name' => $this->full_name,
            'email' => $this->user->email ?? null,
            'phone_number' => $this->user->phone ?? null,
            'is_verified' => $this->is_verified,
        ];
    }
}
