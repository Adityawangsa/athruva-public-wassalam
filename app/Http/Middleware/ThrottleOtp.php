<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleOtp
{
    public function handle(Request $request, Closure $next): Response
    {
        // Limit based on identifier (email/phone) or IP, max 3 attempts per 15 minutes.
        $key = 'otp_' . ($request->input('identifier') ?? $request->ip());
        $maxAttempts = 3;
        $decayMinutes = 15;

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return response()->json([
                'success' => false,
                'code' => 'RATE_LIMITED',
                'message' => 'Terlalu banyak permintaan. Silakan coba lagi dalam beberapa saat.'
            ], 429);
        }

        RateLimiter::hit($key, $decayMinutes * 60);

        return $next($request);
    }
}
