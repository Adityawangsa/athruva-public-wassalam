<?php

namespace App\Http\Requests;

use App\Enums\UserStatusEnum;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateUserStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // Mengizinkan nilai 'active', 'inactive', 'suspended'
            'status' => ['required', Rule::enum(UserStatusEnum::class)],
        ];
    }
}
