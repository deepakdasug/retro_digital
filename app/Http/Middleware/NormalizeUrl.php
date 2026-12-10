<?php

namespace App\Http\Middleware;

use App\Support\SeoIndexing;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Collapses every URL variant onto one canonical form.
 *
 * - http -> https and non-www -> www (config: seo.canonical_url)
 * - uppercase paths -> lowercase
 * - duplicate slashes collapsed, trailing slash removed
 *
 * Search engines only ever see one URL per page, which prevents duplicate
 * content and "1, 2, 3" style near-duplicate URLs from being indexed.
 */
class NormalizeUrl
{
    public function handle(Request $request, Closure $next): Response
    {
        // Never touch preview/staging/local hosts that are already noindexed.
        if (SeoIndexing::shouldNoindex($request->getHost())) {
            return $next($request);
        }

        $canonicalBase = rtrim((string) config('seo.canonical_url'), '/');

        if ($canonicalBase === '') {
            return $next($request);
        }

        $canonicalScheme = strtolower((string) (parse_url($canonicalBase, PHP_URL_SCHEME) ?: 'https'));
        $canonicalHost = strtolower((string) (parse_url($canonicalBase, PHP_URL_HOST) ?: ''));
        $canonicalPort = parse_url($canonicalBase, PHP_URL_PORT);

        if ($canonicalHost === '') {
            return $next($request);
        }

        // Guard against an accidentally configured localhost canonical URL in
        // production: never redirect real traffic to localhost.
        $localHosts = ['localhost', '127.0.0.1', '::1'];
        if (in_array($canonicalHost, $localHosts, true) && ! in_array(strtolower($request->getHost()), $localHosts, true)) {
            return $next($request);
        }

        // Make every generated URL (canonical tags, sitemap, links) use the
        // single canonical origin, regardless of the host used to reach us.
        URL::forceRootUrl($canonicalBase);
        URL::forceScheme($canonicalScheme);

        if (! config('seo.normalize_urls', true) || ! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        $path = '/' . ltrim($request->path(), '/');

        $normalized = $path;
        $normalized = (string) preg_replace('#/{2,}#', '/', $normalized);

        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }

        $normalized = (string) preg_replace_callback(
            '/[A-Z]/',
            static fn (array $match): string => strtolower($match[0]),
            $normalized
        );

        $isDefaultPort = $canonicalPort === null
            || ($canonicalScheme === 'https' && (int) $canonicalPort === 443)
            || ($canonicalScheme === 'http' && (int) $canonicalPort === 80);

        $targetOrigin = $canonicalScheme . '://' . $canonicalHost
            . ($isDefaultPort ? '' : ':' . $canonicalPort);
        $currentOrigin = $request->getScheme() . '://' . $request->getHttpHost();

        $originChanged = strtolower($currentOrigin) !== strtolower($targetOrigin);
        $pathChanged = $normalized !== $path;

        if (! $originChanged && ! $pathChanged) {
            return $next($request);
        }

        $query = $request->getQueryString();

        return redirect()->to($targetOrigin . $normalized . ($query ? '?' . $query : ''), 301);
    }
}
