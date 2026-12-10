<?php

namespace App\Support;

/**
 * Keeps the generated sitemap.xml in sync with published content.
 *
 * The sitemap file is deleted whenever a URL-bearing model is created,
 * updated or removed. The next request to /sitemap.xml regenerates it, so
 * new pages are discoverable immediately instead of waiting for the weekly
 * scheduled run.
 */
class SitemapCache
{
    public static function path(): string
    {
        return storage_path('app/sitemap.xml');
    }

    public static function flush(): void
    {
        $path = static::path();

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function isStale(int $maxAgeSeconds = 3600): bool
    {
        $path = static::path();

        if (! is_file($path)) {
            return true;
        }

        return (time() - (int) filemtime($path)) > $maxAgeSeconds;
    }
}
