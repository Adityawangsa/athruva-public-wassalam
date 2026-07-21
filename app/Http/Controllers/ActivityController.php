<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\ActivityResource;
use App\Services\ActivityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function __construct(private readonly ActivityService $activityService) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['page', 'limit', 'category', 'dateRange']);
        $result = $this->activityService->getActivityHistory($request->user()->member, $filters);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat aktivitas berhasil dimuat',
            'data' => [
                'summary' => $result['summary'],
                'data' => ActivityResource::collection($result['data']),
                'pagination' => $result['pagination']
            ]
        ]);
    }
}
