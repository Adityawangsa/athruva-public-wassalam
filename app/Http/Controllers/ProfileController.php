<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profileService) {}

    public function show(Request $request): JsonResponse
    {
        $member = $request->user()->member;
        $member->loadMissing(['user', 'memberships.package']);
        
        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil dimuat.',
            'data' => new ProfileResource($member)
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $member = $this->profileService->updateProfile($request->user()->member, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => new ProfileResource($member)
        ]);
    }
}
