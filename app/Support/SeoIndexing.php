<?php

namespace App\Support;

class SeoIndexing
{
    public static function shouldNoindex(?string $host = null): bool
    {
        if (config('seo.noindex')) {
            return true;
        }

        $host = strtolower(trim($host ?? request()->getHost()));
        $indexableHosts = config('seo.indexable_hosts', []);

        return ! in_array($host, $indexableHosts, true);
    }
}
