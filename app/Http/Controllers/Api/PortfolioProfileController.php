<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PortfolioProfile\UpdatePortfolioProfileRequest;
use App\Http\Resources\Api\PortfolioProfileResource;
use App\Services\PortfolioProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortfolioProfileController extends Controller
{
    public function __construct(private readonly PortfolioProfileService $profileService) {}

    public function show(): JsonResponse
    {
        try {
            return $this->successResponse(new PortfolioProfileResource($this->profileService->getOrCreate()));
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to fetch portfolio profile.', status: 500);
        }
    }

    public function update(UpdatePortfolioProfileRequest $request): JsonResponse
    {
        try {
            return $this->successResponse(
                new PortfolioProfileResource($this->profileService->update($request->validated())),
                'Profile updated successfully.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to update profile.', status: 500);
        }
    }

    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp,avif,heic,heif', 'max:5120'],
        ]);

        try {
            $profile = $this->profileService->getOrCreate();

            return $this->successResponse(
                new PortfolioProfileResource($this->profileService->uploadAvatar($request->file('avatar'), $profile->avatar)),
                'Avatar uploaded successfully.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to upload avatar.', status: 500);
        }
    }

    public function destroyAvatar(): JsonResponse
    {
        try {
            $profile = $this->profileService->getOrCreate();

            return $this->successResponse(
                new PortfolioProfileResource($this->profileService->deleteAvatar($profile->avatar)),
                'Avatar removed.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to remove avatar.', status: 500);
        }
    }

    public function uploadResume(Request $request): JsonResponse
    {
        $request->validate([
            'resume' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        try {
            $profile = $this->profileService->getOrCreate();

            return $this->successResponse(
                new PortfolioProfileResource($this->profileService->uploadResume($request->file('resume'), $profile->resume_url)),
                'Resume uploaded successfully.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to upload resume.', status: 500);
        }
    }

    public function destroyResume(): JsonResponse
    {
        try {
            $profile = $this->profileService->getOrCreate();

            return $this->successResponse(
                new PortfolioProfileResource($this->profileService->deleteResume($profile->resume_url)),
                'Resume removed.'
            );
        } catch (\Throwable $e) {
            return $this->errorResponse('Unable to remove resume.', status: 500);
        }
    }
}
