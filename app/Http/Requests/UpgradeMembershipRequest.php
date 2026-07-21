<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpgradeMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi dasar; pengguna harus memiliki entitas member.
        return $this->user()?->member !== null;
    }

    public function rules(): array
    {
        return [
            'targetPlanId' => ['required', 'integer', 'exists:membership_packages,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'targetPlanId.required' => 'ID Paket Target wajib diisi.',
            'targetPlanId.exists' => 'Paket yang dipilih tidak valid atau tidak ditemukan.',
        ];
    }
}
