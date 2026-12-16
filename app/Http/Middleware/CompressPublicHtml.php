<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\AcceptHeader;
use Symfony\Component\HttpFoundation\Response;

class CompressPublicHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Leave redirects, authenticated pages, file downloads and streams alone.
        if (! $request->isMethod('GET') || ! $response->isOk()
            || ! $request->routeIs('home', 'about', 'careers', 'faqs', 'blog', 'blog.show',
                'contact.page', 'privacy-policy', 'terms', 'services.*', 'industries.*', 'webpages.show')
            || ! str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')
            || $response->headers->has('Content-Encoding') || $response->headers->has('Content-Disposition')
            || $response->headers->hasCacheControlDirective('no-transform')
            || ! function_exists('gzencode') || ini_get('zlib.output_compression')
            || $request->user() || $request->session()->hasOldInput()) {
            return $response;
        }

        $response->setVary('Accept-Encoding', false);
        $encodings = AcceptHeader::fromString($request->header('Accept-Encoding'));
        if (($encodings->get('gzip')?->getQuality() ?? 0) <= 0) {
            return $response;
        }

        $html = $response->getContent();
        if (is_string($html) && strlen($html) > 2048 && ($compressed = gzencode($html, 5)) !== false) {
            $response->setContent($compressed);
            $response->headers->set('Content-Encoding', 'gzip');
            $response->headers->remove('Content-Length');
        }

        return $response;
    }
}
