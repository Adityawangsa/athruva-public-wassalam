<?php

declare(strict_types=1);

namespace App\Adapters\Midtrans;

use Illuminate\Support\Facades\Config;

class MidtransSignatureVerifier
{
    /**
     * Verifies the SHA512 signature from Midtrans webhook.
     */
    public function verify(string $orderId, string $statusCode, string $grossAmount, string $signatureKey): bool
    {
        $serverKey = Config::get('services.midtrans.server_key');
        
        $inputString = $orderId . $statusCode . $grossAmount . $serverKey;
        $calculatedHash = hash('sha512', $inputString);

        return hash_equals($calculatedHash, $signatureKey);
    }
}
