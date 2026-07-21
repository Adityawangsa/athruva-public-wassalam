<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\InvalidSignatureException;
use App\Http\Requests\MidtransWebhookRequest;
use App\Services\WebhookService;
use Exception;
use Illuminate\Http\JsonResponse;

class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookService $webhookService
    ) {}

    public function handleMidtransNotification(MidtransWebhookRequest $request): JsonResponse
    {
        try {
            // Ambil header X-Midtrans-Signature jika tersedia sebagai fallback
            $signatureHeader = $request->header('X-Midtrans-Signature', '');

            $this->webhookService->processMidtransWebhook(
                $request->validated(),
                $signatureHeader
            );

            return response()->json(['status' => 'success'], 200);

        } catch (InvalidSignatureException $e) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_SIGNATURE',
                'message' => 'Signature key tidak valid'
            ], 401);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_PAYLOAD',
                'message' => $e->getMessage()
            ], 400);

        } catch (\DomainException $e) {
            // Memberitahu Midtrans bahwa transisi status ditolak (HTTP 409) agar retry dihentikan.
            return response()->json([
                'success' => false,
                'code' => 'CONFLICT',
                'message' => $e->getMessage()
            ], 409);

        } catch (Exception $e) {
            // Kembalikan 500 agar Midtrans melakukan retry jika terjadi kegagalan sistem internal
            return response()->json([
                'success' => false,
                'code' => 'INTERNAL_ERROR',
                'message' => 'Terjadi kesalahan sistem'
            ], 500);
        }
    }
}
