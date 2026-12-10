<?php

namespace App\Http\Middleware;

use App\Support\SeoIndexing;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddRobotsDirectives
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (SeoIndexing::shouldNoindex($request->getHost())) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');
        } elseif ($request->is('admin', 'admin/*', 'login', 'register', 'forgot-password', 'reset-password/*', 'two-factor-challenge')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
