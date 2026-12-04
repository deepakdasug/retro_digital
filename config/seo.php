<?php

return [
    'noindex' => (bool) env('SEO_NOINDEX', false),
    'indexable_hosts' => array_values(array_filter(array_map(
        static fn (string $host): string => strtolower(trim($host)),
        explode(',', (string) env('SEO_INDEXABLE_HOSTS', 'retrotechdigital.com,www.retrotechdigital.com'))
    ))),
];
