<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortfolioTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Portfolio-Token');
        $expected = config('services.portfolio.token');

        if (!$expected || !$token || !hash_equals($expected, $token)) {
            return ApiResponse::error('Unauthorized.', [], 401);
        }

        return $next($request);
    }
}
