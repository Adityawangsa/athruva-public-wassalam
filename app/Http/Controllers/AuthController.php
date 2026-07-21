<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\ExpiredTokenException;
use App\Exceptions\InvalidOtpException;
use App\Exceptions\UnverifiedAccountException;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResendOtpRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Http\Requests\VerifyOtpRequest;
use App\Http\Resources\AuthTokenResource;
use App\Services\AuthService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $data = $this->authService->register($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Registrasi berhasil. Kode verifikasi telah dikirim ke email Anda.',
                'data' => $data,
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => 'Terjadi kesalahan sistem.',
            ], 500);
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $data = $this->authService->login(
                $request->validated('identifier'), 
                $request->validated('password')
            );

            return response()->json([
                'success' => true,
                'message' => 'Login berhasil',
                'data' => new AuthTokenResource($data),
            ], 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_CREDENTIALS',
                'message' => $e->getMessage(),
            ], 401);
        } catch (UnverifiedAccountException $e) {
            return response()->json([
                'success' => false,
                'code' => 'ACCOUNT_NOT_VERIFIED',
                'message' => $e->getMessage(),
            ], 403);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => 'Terjadi kesalahan sistem.',
            ], 500);
        }
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil',
        ]);
    }

    public function verifyEmail(VerifyOtpRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->verifyOtp(
                $request->validated('identifier'), 
                $request->validated('otp_code')
            );

            $data = $this->authService->loginWithToken($user);

            return response()->json([
                'success' => true,
                'message' => 'Verifikasi berhasil',
                'data' => new AuthTokenResource($data),
            ], 200);
        } catch (InvalidArgumentException | InvalidOtpException $e) {
            return response()->json([
                'success' => false,
                'code' => 'OTP_INVALID_OR_EXPIRED',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        try {
            $data = $this->authService->resendOtp(
                $request->validated('identifier'),
                $request->validated('purpose')
            );

            return response()->json($data, 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_FOUND',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['identifier' => ['required', 'string']]);

        try {
            $data = $this->authService->forgotPassword($request->input('identifier'));

            return response()->json($data, 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'NOT_FOUND',
                'message' => 'Email/nomor HP tidak ditemukan.',
            ], 404);
        }
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $data = $this->authService->resetPassword(
                $request->validated('reset_token'),
                $request->validated('new_password')
            );

            return response()->json($data, 200);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_TOKEN',
                'message' => $e->getMessage(),
            ], 400);
        } catch (ExpiredTokenException $e) {
            return response()->json([
                'success' => false,
                'code' => 'TOKEN_EXPIRED',
                'message' => $e->getMessage(),
            ], 410);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'code' => 'SERVER_ERROR',
                'message' => 'Terjadi kesalahan sistem.',
            ], 500);
        }
    }
}
