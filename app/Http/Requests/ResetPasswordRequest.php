<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reset_token' => ['required', 'string'], // V2: token from OTP verification
            'new_password' => [
                'required', 
                'string', 
                'min:8', 
                'max:50', 
                'regex:/^(?=.*[A-Z])(?=.*[0-9]).{8,}$/'
            ],
            'new_password_confirmation' => ['required', 'same:new_password'],
        ];
    }
}
