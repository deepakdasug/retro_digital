<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Search Indexing
    |--------------------------------------------------------------------------
    |
    | Only the hosts listed below are allowed to be indexed. Every other host
    | (staging, previews, IP addresses, localhost) receives a noindex header
    | and an empty sitemap so duplicate environments never enter the index.
    |
    */

    'noindex' => (bool) env('SEO_NOINDEX', false),

    'indexable_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('SEO_INDEXABLE_HOSTS', 'retrotechdigital.com,www.retrotechdigital.com'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Canonical Origin
    |--------------------------------------------------------------------------
    |
    | A single canonical scheme + host for every generated URL. All requests
    | to other variants (http, non-www, uppercase paths, duplicate slashes,
    | trailing slashes) are 301 redirected here so search engines only ever
    | crawl one version of each URL.
    |
    | Leave null to fall back to APP_URL (useful for local development).
    |
    */

    'canonical_url' => env('SEO_CANONICAL_URL') ?: env('APP_URL', 'http://localhost'),

    /*
    |--------------------------------------------------------------------------
    | URL Normalisation
    |--------------------------------------------------------------------------
    |
    | When enabled, requests are redirected to the canonical origin, paths are
    | lowercased and trailing / duplicate slashes are removed. Disable this if
    | a proxy or CDN already performs the same redirects.
    |
    */

    'normalize_urls' => (bool) env('SEO_NORMALIZE_URLS', true),

    /*
    |--------------------------------------------------------------------------
    | Verification & Analytics
    |--------------------------------------------------------------------------
    */

    'google_site_verification' => env('GOOGLE_SITE_VERIFICATION'),
    'bing_site_verification' => env('BING_SITE_VERIFICATION'),
    'google_analytics_id' => env('GOOGLE_ANALYTICS_ID'),

    /*
    |--------------------------------------------------------------------------
    | Organisation Details (schema.org)
    |--------------------------------------------------------------------------
    */

    'organization' => [
        'name' => env('SEO_ORG_NAME', 'Retrotech Digital'),
        'legal_name' => env('SEO_ORG_LEGAL_NAME', 'Retrotech Business Solutions Pvt Ltd'),
        'email' => env('SEO_ORG_EMAIL', 'info@retrotechdigital.com'),
        'telephone' => env('SEO_ORG_PHONE', '+91-9910836538'),
        'street' => env('SEO_ORG_STREET', 'O-126, O-145, O-146 The Shopping Mall, Arjun Marg, DLF Phase 1'),
        'locality' => env('SEO_ORG_LOCALITY', 'Gurugram'),
        'region' => env('SEO_ORG_REGION', 'Haryana'),
        'postal_code' => env('SEO_ORG_POSTAL_CODE', '122002'),
        'country' => env('SEO_ORG_COUNTRY', 'IN'),
    ],

];
