<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OtpPurposeEnum;
use App\Enums\UserStatusEnum;
use App\Exceptions\ExpiredTokenException;
use App\Exceptions\InvalidOtpException;
use App\Exceptions\UnverifiedAccountException;
use App\Models\Member;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AuthService
{
    public function __construct(
        private readonly User $userModel,
        private readonly Member $memberModel,
        private readonly Otp $otpModel
    ) {}

    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = $this->userModel->create([
                'username' => 'U' . time(),
                'email' => $data['email'],
                'phone' => $data['phone_number'],
                'password' => Hash::make($data['password']),
                'role' => 'member',
                'status' => UserStatusEnum::ACTIVE,
            ]);

            $member = $this->memberModel->create([
                'user_id' => $user->id,
                'nik' => $data['nik'],
                'full_name' => $data['full_name'],
                'sponsor_code' => $data['referral_code'] ?? null,
                'referral_code' => 'ALT' . strtoupper(Str::random(5)),
                'province' => $data['province'],
                'city' => $data['city'],
                'is_verified' => false,
                'join_date' => now()->toDateString(),
            ]);

            $this->generateAndSendOtp($user->email, OtpPurposeEnum::EMAIL_VERIFICATION->value);

            return [
                'member_id' => 'MBR-' . str_pad((string)$member->id, 9, '0', STR_PAD_LEFT),
                'email' => $user->email,
                'otp_expires_in' => 300,
            ];
        });
    }

    public function login(string $identifier, string $password): array
    {
        $user = $this->userModel->where('email', $identifier)
                                ->orWhere('phone', $identifier)
                                ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new InvalidArgumentException('Email/nomor HP atau password salah.');
        }

        if ($user->member && ! $user->member->is_verified) {
            throw new UnverifiedAccountException('Akun belum diverifikasi. Silakan cek email untuk kode OTP.');
        }

        return $this->loginWithToken($user);
    }

    public function loginWithToken(User $user): array
    {
        $user->tokens()->delete();
        $token = $user->createToken('auth_token')->plainTextToken;
        $user->load('member');

        return [
            'access_token' => $token,
            'refresh_token' => 'dummy_refresh_token_for_v2',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'member' => $user->member,
        ];
    }
    
    public function verifyOtp(string $identifier, string $code): User
    {
        return DB::transaction(function () use ($identifier, $code) {
            $otp = $this->otpModel->where('identifier', $identifier)
                ->where('purpose', OtpPurposeEnum::EMAIL_VERIFICATION->value)
                ->where('is_used', false)
                ->latest('id')
                ->lockForUpdate() // PREVENT RACE CONDITION
                ->first();

            if (! $otp || $otp->code !== $code || now()->greaterThan($otp->expires_at)) {
                throw new InvalidOtpException('Kode verifikasi salah atau sudah kedaluwarsa.');
            }

            $otp->update(['is_used' => true]);

            $user = $this->userModel->where('email', $identifier)->orWhere('phone', $identifier)->first();

            if (! $user) {
                throw new InvalidArgumentException('Pengguna tidak ditemukan.');
            }

            if ($user->member) {
                $user->member->update(['is_verified' => true]);
            }

            return $user;
        });
    }

    public function resendOtp(string $identifier, string $purpose): array
    {
        $user = $this->userModel->where('email', $identifier)
                                ->orWhere('phone', $identifier)
                                ->first();

        if (! $user) {
            throw new InvalidArgumentException('Email/nomor HP tidak ditemukan.');
        }

        $this->generateAndSendOtp($identifier, $purpose);

        return [
            'success' => true,
            'message' => 'Kode OTP baru telah dikirim.',
        ];
    }

    public function forgotPassword(string $identifier): array
    {
        $user = $this->userModel->where('email', $identifier)
                                ->orWhere('phone', $identifier)
                                ->first();

        if (! $user) {
            throw new InvalidArgumentException('Email/nomor HP tidak ditemukan.');
        }

        $this->generateAndSendOtp($identifier, OtpPurposeEnum::PASSWORD_RESET->value);

        return [
            'success' => true,
            'message' => 'Kode verifikasi telah dikirim.',
        ];
    }

    public function verifyPasswordResetOtp(string $identifier, string $code): string
    {
        return DB::transaction(function () use ($identifier, $code) {
            $otp = $this->otpModel->where('identifier', $identifier)
                ->where('purpose', OtpPurposeEnum::PASSWORD_RESET->value)
                ->where('is_used', false)
                ->latest('id')
                ->lockForUpdate() // PREVENT RACE CONDITION
                ->first();

            if (! $otp || $otp->code !== $code || now()->greaterThan($otp->expires_at)) {
                throw new InvalidOtpException('Kode verifikasi salah atau sudah kedaluwarsa.');
            }

            $otp->update(['is_used' => true]);

            // Generate a simple reset token (in production, use signed JWT)
            $resetToken = base64_encode($identifier . '|' . now()->addMinutes(15)->timestamp . '|' . Str::random(32));

            return $resetToken;
        });
    }

    public function resetPassword(string $resetToken, string $newPassword): array
    {
        // Decode reset token
        $decoded = base64_decode($resetToken);
        $parts = explode('|', $decoded);

        if (count($parts) !== 3) {
            throw new InvalidArgumentException('Reset token tidak valid.');
        }

        [$identifier, $expiry, ] = $parts;

        if (now()->timestamp > (int) $expiry) {
            throw new ExpiredTokenException('Reset token sudah kedaluwarsa.');
        }

        return DB::transaction(function () use ($identifier, $newPassword) {
            $user = $this->userModel->where('email', $identifier)
                                    ->orWhere('phone', $identifier)
                                    ->first();

            if (! $user) {
                throw new InvalidArgumentException('Pengguna tidak ditemukan.');
            }

            $user->update([
                'password' => Hash::make($newPassword)
            ]);

            return ['success' => true, 'message' => 'Password berhasil diperbarui.'];
        });
    }

    private function generateAndSendOtp(string $identifier, string $purpose): void
    {
        $code = (string) random_int(100000, 999999);
        
        $this->otpModel->create([
            'identifier' => $identifier,
            'code' => $code,
            'purpose' => $purpose,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(5),
            'is_used' => false,
        ]);
    }
}
