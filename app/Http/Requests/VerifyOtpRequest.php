<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string'], // V2: email or phone
            'otp_code' => ['required', 'string', 'size:6', 'regex:/^[0-9]{6}$/'], // V2: renamed from otp
        ];
    }
}
