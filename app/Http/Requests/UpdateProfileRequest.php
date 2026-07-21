<?php
declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phoneNumber' => ['nullable', 'string', 'regex:/^08[0-9]{8,11}$/'],
            'email' => ['nullable', 'email'],
            'province' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'fullAddress' => ['nullable', 'string', 'max:255'],
            'postalCode' => ['nullable', 'string', 'max:10'],
            'gender' => ['nullable', 'in:male,female'],
            
            // Rejection rules for KYC fields
            'fullName' => ['prohibited_if:is_verified,true'],
            'nik' => ['prohibited_if:is_verified,true'],
        ];
    }

    public function messages(): array
    {
        return [
            'fullName.prohibited_if' => 'Field fullName bersifat read-only setelah verifikasi KYC.',
            'nik.prohibited_if' => 'Field nik bersifat read-only setelah verifikasi KYC.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Inject verification status to allow rule evaluation
        $this->merge([
            'is_verified' => $this->user()?->member?->is_verified ?? false,
        ]);
    }
}
