<?php

namespace App\Support;

final class SiteAsset
{
    public static function url(string $path): string
    {
        // A newly edited source must work even before the next frontend build.
        $source = public_path($path);
        $hash = substr(sha1_file($source), 0, 12);
        $built = "build/site/{$hash}/{$path}";

        // The public stylesheet omits admin-only selectors.
        if (! request()->routeIs('admin.*') && is_file(public_path($built))) {
            return asset($built);
        }

        return asset($path).'?v='.$hash;
    }
}
