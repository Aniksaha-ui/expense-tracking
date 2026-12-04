<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicStorageUrl
{
    public static function trainingImage(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $path = trim($path);
        $base = rtrim((string) config('filesystems.training_image_url'), '/');
        if ($base === '') {
            return self::resolve($path);
        }

        if (preg_match('~(?:^|/)storage/(trainings/images/[^?#]+)([?#].*)?$~i', $path, $matches)) {
            return $base.'/'.$matches[1].($matches[2] ?? '');
        }
        if (preg_match('~^/?(trainings/images/[^?#]+)([?#].*)?$~i', $path, $matches)) {
            return $base.'/'.$matches[1].($matches[2] ?? '');
        }

        return self::resolve($path);
    }

    /**
     * Resolve a path stored on the public disk to an absolute URL.
     * Uses the active HTTP request host/base path when available so local dev
     * (`http://127.0.0.1:8000`) and production subfolder deployments both work.
     */
    public static function resolve(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (preg_match('/^(https?:)?\/\//i', $trimmed) || str_starts_with($trimmed, 'mailto:')) {
            return $trimmed;
        }

        $relative = ltrim($trimmed, '/');

        if (! app()->runningInConsole() && app()->bound('request') && request()->getHttpHost() !== '') {
            return url('storage/'.$relative);
        }

        return Storage::disk('public')->url($relative);
    }
}
