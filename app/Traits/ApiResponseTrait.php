<?php
declare(strict_types=1);

namespace App\Traits;

use Illuminate\Http\JsonResponse;

trait ApiResponseTrait
{
    protected function successResponse(string $message = 'Success', mixed $data = null, int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code);
    }

    protected function errorResponse(string $message, string $errorCode = 'ERROR', int $code = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'code' => $errorCode,
            'message' => $message,
        ], $code);
    }
}
