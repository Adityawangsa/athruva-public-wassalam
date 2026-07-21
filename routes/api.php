<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    
    // ======================================================================
    // Authentication Routes (Public) - V2
    // ======================================================================
    Route::prefix('auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        // Throttle protected routes (rate-limited auth/OTP endpoints)
        Route::middleware('throttle.otp')->group(function () {
            Route::post('login', [AuthController::class, 'login']);
            Route::post('verify-otp', [AuthController::class, 'verifyEmail']);
            Route::post('resend-otp', [AuthController::class, 'resendOtp']);
            Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        });
        
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    // ======================================================================
    // Webhook Routes (Public, Signature-Verified) - V2
    // ======================================================================
    Route::post('webhooks/midtrans-notification', [WebhookController::class, 'handleMidtransNotification']);

    // ======================================================================
    // Authenticated Routes (Protected by Sanctum) - V2
    // ======================================================================
    Route::middleware('auth:sanctum')->group(function () {
        
        Route::post('auth/logout', [AuthController::class, 'logout']);

        // Package 2: Member Portal Scope
        Route::prefix('member')->group(function () {
            Route::get('dashboard', [\App\Http\Controllers\DashboardController::class, 'index']);
            Route::get('profile', [\App\Http\Controllers\ProfileController::class, 'show']);
            Route::patch('profile', [\App\Http\Controllers\ProfileController::class, 'update']);
            Route::get('activity', [\App\Http\Controllers\ActivityController::class, 'index']);
            
            Route::get('membership', [MembershipController::class, 'active']);
        });

        // Package 3: Membership & Payment
        Route::prefix('membership')->group(function () {
            Route::get('plans', [MembershipController::class, 'packages']);
            Route::post('upgrade', [MembershipController::class, 'upgrade']);
            Route::post('renew', [MembershipController::class, 'renew']);
            Route::get('payments/{invoiceId}/status', [MembershipController::class, 'paymentStatus']);
        });
        
    });
});
