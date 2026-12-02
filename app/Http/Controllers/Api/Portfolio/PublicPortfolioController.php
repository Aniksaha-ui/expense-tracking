<?php

namespace App\Http\Controllers\Api\Portfolio;

use App\Http\Controllers\Controller;
use App\Services\PortfolioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicPortfolioController extends Controller
{
    public function __construct(
        private readonly PortfolioService $portfolioService,
    ) {
    }

    public function home(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getProfile());
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function profile(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getProfile());
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function experiences(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getExperiences());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function projects(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getProjects());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function project(int $id): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getProject($id));
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function publications(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getPublications());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function testimonials(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getTestimonials());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function trainings(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getTrainings());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function services(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getServices());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function achievements(Request $request): JsonResponse
    {
        try {
            $type = $request->filled('type') ? $request->query('type') : null;

            return $this->successResponse($this->portfolioService->getAchievements($type));
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function blogCategories(): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getBlogCategories());
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function blogs(Request $request): JsonResponse
    {
        try {
            $perPage = max(1, min(200, (int) $request->query('per_page', 100)));
            $page = max(1, (int) $request->query('page', 1));
            $category = $request->filled('category') ? $request->query('category') : null;

            return $this->successResponse(
                $this->portfolioService->getBlogs($perPage, $page, $category)
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function blog(int $id): JsonResponse
    {
        try {
            return $this->successResponse($this->portfolioService->getBlog($id));
        } catch (\RuntimeException $e) {
            return $this->errorResponse($e->getMessage(), status: 404);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }

    public function contact(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|max:255',
            'message' => 'required|string|max:5000',
        ]);

        try {
            $this->portfolioService->storeContact($validated);

            return $this->successResponse([], 'Message sent successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), status: 500);
        }
    }
}
