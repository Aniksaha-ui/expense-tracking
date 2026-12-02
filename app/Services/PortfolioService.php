<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PortfolioService
{
    public function getProfile(): object
    {
        $profile = DB::table('profiles')->first();

        if (!$profile) {
            throw new RuntimeException('Profile not found.');
        }

        return $profile;
    }

    public function getExperiences(): Collection
    {
        return DB::table('expriences')
            ->where('status', 1)
            ->orderByRaw('CASE WHEN is_current = 1 THEN 0 ELSE 1 END, start_date DESC')
            ->get();
    }

    public function getProjects(): Collection
    {
        return DB::table('projects')
            ->where('isPublished', 1)
            ->orderBy('published_at', 'desc')
            ->get();
    }

    public function getProject(int $id): object
    {
        $project = DB::table('projects')
            ->where('id', $id)
            ->where('isPublished', 1)
            ->first();

        if (!$project) {
            throw new RuntimeException('Project not found.');
        }

        return $project;
    }

    public function getPublications(): Collection
    {
        return DB::table('publications')
            ->where('status', 1)
            ->orderBy('publication_date', 'desc')
            ->get();
    }

    public function getTestimonials(): Collection
    {
        return DB::table('testimonials')
            ->where('status', 1)
            ->orderBy('id', 'desc')
            ->get();
    }

    public function getTrainings(): Collection
    {
        return DB::table('trainings')
            ->where('status', 1)
            ->orderBy('start_date', 'desc')
            ->get();
    }

    public function getServices(): Collection
    {
        return DB::table('services')
            ->where('status', 1)
            ->orderBy('id', 'asc')
            ->get();
    }

    public function getAchievements(?string $type = null): Collection
    {
        $query = DB::table('achievements')->where('user_id', 1);

        if ($type !== null) {
            $query->where('type', $type);
        }

        return $query->orderBy('achieved_on', 'desc')->get();
    }

    public function getBlogCategories(): Collection
    {
        return DB::table('blogs')
            ->where('isPublished', 1)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');
    }

    public function getBlogs(int $perPage, int $page, ?string $category = null): array
    {
        $query = DB::table('blogs')->where('isPublished', 1);

        if ($category !== null) {
            $query->where('category', $category);
        }

        $total = $query->count();
        $items = (clone $query)
            ->orderBy('published_date', 'desc')
            ->offset(($page - 1) * $perPage)
            ->limit($perPage)
            ->get();

        return [
            'data'         => $items,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
        ];
    }

    public function getBlog(int $id): object
    {
        $blog = DB::table('blogs')
            ->where('id', $id)
            ->where('isPublished', 1)
            ->first();

        if (!$blog) {
            throw new RuntimeException('Blog not found.');
        }

        DB::table('blogs')->where('id', $id)->increment('view_count');
        $blog->view_count = ($blog->view_count ?? 0) + 1;

        return $blog;
    }

    public function storeContact(array $data): void
    {
        DB::table('contacts')->insert([
            'name'       => $data['name'],
            'email'      => $data['email'],
            'message'    => $data['message'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
