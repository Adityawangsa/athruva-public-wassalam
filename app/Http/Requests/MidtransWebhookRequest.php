<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MidtransWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Otorisasi sudah dilakukan oleh Middleware VerifyMidtransSignature
        return true; 
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'gross_amount' => ['required'], // Midtrans sends as string sometimes
            'signature_key' => ['required', 'string'],
        ];
    }
}
