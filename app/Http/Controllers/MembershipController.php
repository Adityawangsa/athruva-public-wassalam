<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\TransactionTypeEnum;
use App\Http\Requests\RenewMembershipRequest;
use App\Http\Requests\UpgradeMembershipRequest;
use App\Interfaces\PaymentGatewayInterface;
use App\Services\MembershipService;
use App\Services\Payment\InvoiceService;
use App\Services\Payment\TransactionService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends Controller
{
    public function __construct(
        private readonly MembershipService $membershipService,
        private readonly InvoiceService $invoiceService,
        private readonly TransactionService $transactionService,
        private readonly PaymentGatewayInterface $paymentGateway
    ) {}

    /**
     * GET /membership
     * Ambil status membership saat ini.
     */
    public function active(Request $request): JsonResponse
    {
        $data = $this->membershipService->getActiveMembership($request->user()->member);

        return $this->successResponse('Success', $data ?: (object)[]);
    }

    /**
     * GET /membership/plans
     * Ambil daftar paket membership yang tersedia.
     */
    public function packages(Request $request): JsonResponse
    {
        $data = $this->membershipService->getPackages($request->user()->member);

        return $this->successResponse('Success', $data);
    }

    /**
     * POST /membership/upgrade
     * Ajukan upgrade tier membership.
     * Flow: Validasi Kelayakan -> Cek Invoice Aktif -> Buat Invoice -> Generate Payment URL -> Return PaymentInvoice
     */
    public function upgrade(UpgradeMembershipRequest $request): JsonResponse
    {
        try {
            $member = $request->user()->member;

            // 1. Cek apakah ada invoice aktif yang belum dibayar
            $activeInvoice = $this->transactionService->getActiveInvoice($member);
            if ($activeInvoice) {
                return $this->errorResponse(
                    'Anda masih memiliki invoice aktif yang belum dibayar.',
                    'ACTIVE_INVOICE_EXISTS',
                    409
                );
            }

            // 2. Validasi kelayakan upgrade (Business Rules via MembershipService -> EligibilityService)
            $targetPackage = $this->membershipService->processUpgradeRequest(
                $member,
                (int) $request->validated('targetPlanId')
            );

            // 3. Buat Invoice
            $transaction = $this->invoiceService->generateInvoice($member, $targetPackage, TransactionTypeEnum::UPGRADE);

            // 4. Generate Payment URL dari Midtrans
            $paymentResponse = $this->paymentGateway->generatePaymentUrl(
                $transaction->transaction_id,
                (float) $transaction->nominal,
                [
                    'first_name' => $member->full_name,
                    'email' => $member->user->email,
                ]
            );

            return $this->successResponse('Upgrade berhasil diproses, silakan selesaikan pembayaran.', [
                'invoiceNumber' => $transaction->transaction_id,
                'type' => TransactionTypeEnum::UPGRADE->value,
                'totalAmountIdr' => (int) $transaction->nominal,
                'qrisImageUrl' => $paymentResponse->paymentUrl,
                'paymentMethod' => 'QRIS - Midtrans',
                'expiresAt' => $transaction->expires_at->toIso8601String(),
                'status' => $transaction->status->value,
            ], 201);

        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), 'VALIDATION_FAILED', 400);
        }
    }

    /**
     * POST /membership/renew
     * Ajukan perpanjangan membership.
     * Flow: Validasi Kelayakan -> Cek Invoice Aktif -> Buat Invoice -> Generate Payment URL -> Return PaymentInvoice
     */
    public function renew(RenewMembershipRequest $request): JsonResponse
    {
        try {
            $member = $request->user()->member;

            // 1. Cek apakah ada invoice aktif yang belum dibayar
            $activeInvoice = $this->transactionService->getActiveInvoice($member);
            if ($activeInvoice) {
                return $this->errorResponse(
                    'Anda masih memiliki invoice aktif yang belum dibayar.',
                    'ACTIVE_INVOICE_EXISTS',
                    409
                );
            }

            // 2. Validasi kelayakan renewal (Business Rules via MembershipService -> EligibilityService)
            $packageToRenew = $this->membershipService->processRenewalRequest($member);

            // 3. Buat Invoice
            $transaction = $this->invoiceService->generateInvoice($member, $packageToRenew, TransactionTypeEnum::RENEWAL);

            // 4. Generate Payment URL dari Midtrans
            $paymentResponse = $this->paymentGateway->generatePaymentUrl(
                $transaction->transaction_id,
                (float) $transaction->nominal,
                [
                    'first_name' => $member->full_name,
                    'email' => $member->user->email,
                ]
            );

            return $this->successResponse('Perpanjangan berhasil diproses, silakan selesaikan pembayaran.', [
                'invoiceNumber' => $transaction->transaction_id,
                'type' => TransactionTypeEnum::RENEWAL->value,
                'totalAmountIdr' => (int) $transaction->nominal,
                'qrisImageUrl' => $paymentResponse->paymentUrl,
                'paymentMethod' => 'QRIS - Midtrans',
                'expiresAt' => $transaction->expires_at->toIso8601String(),
                'status' => $transaction->status->value,
            ], 201);

        } catch (DomainException $e) {
            return $this->errorResponse($e->getMessage(), 'VALIDATION_FAILED', 400);
        }
    }

    /**
     * GET /membership/payments/{invoiceId}/status
     * Cek status pembayaran QRIS (polling endpoint untuk frontend).
     */
    public function paymentStatus(Request $request, string $invoiceId): JsonResponse
    {
        try {
            $transaction = $this->transactionService->getByTransactionId($invoiceId);

            // IDOR Protection: pastikan invoice milik member yang sedang login
            if ($transaction->member_id !== $request->user()->member->id) {
                return $this->errorResponse('Invoice tidak ditemukan.', 'NOT_FOUND', 404);
            }

            return $this->successResponse('Success', [
                'invoiceNumber' => $transaction->transaction_id,
                'status' => $transaction->status->value,
                'verifiedAt' => $transaction->status->value === 'paid' ? $transaction->updated_at->toIso8601String() : null,
                'newExpiryDate' => null, // Akan diisi setelah Listener MembershipActivation aktif
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->errorResponse('Invoice tidak ditemukan.', 'NOT_FOUND', 404);
        }
    }
}
