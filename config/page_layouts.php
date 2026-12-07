<?php

/*
| Category-specific page layouts. Add the public and editor Blade views for
| each category here as those layouts are introduced.
*/
return [
    'services' => [
        'show' => 'services.layouts.service-default-layout',
        'editor' => 'admin.web-pages.services.service-editor',
        'pages' => [
            'social-media-marketing' => [
                'show' => 'services.layouts.service-layout',
            ],
            'seo-services' => [
                'show' => 'services.layouts.service-layout',
            ],
            'video-marketing' => [
                'show' => 'services.layouts.service-layout',
            ],
            'paid-marketing' => [
                'show' => 'services.layouts.service-layout',
            ],
            'email-marketing' => [
                'show' => 'services.layouts.service-layout',
            ],
            'content-marketing' => [
                'show' => 'services.layouts.service-layout',
            ],
            'orm-services' => [
                'show' => 'services.layouts.service-layout',
            ],
            'web-development' => [
                'show' => 'services.layouts.service-layout',
            ],
            'mobile-app-development' => [
                'show' => 'services.layouts.service-layout',
            ],
            'custom-application' => [
                'show' => 'services.layouts.service-layout',
            ],
            'salesforce-erpnext-services' => [
                'show' => 'services.layouts.service-layout',
            ],
            'saas-application' => [
                'show' => 'services.layouts.service-layout',
            ],
            'api-development' => [
                'show' => 'services.layouts.service-layout',
            ],
            'software-development' => [
                'show' => 'services.layouts.service-layout',
            ],
            'whatsapp-integration' => [
                'show' => 'services.layouts.service-layout',
            ],
        ],
    ],
    'insights' => [
        'show' => 'services.layouts.service-default-layout',
        'editor' => 'admin.web-pages.services.service-editor',
    ],
    'others' => [
        'show' => 'services.layouts.service-default-layout',
        'editor' => 'admin.web-pages.services.service-editor',
    ],
];
