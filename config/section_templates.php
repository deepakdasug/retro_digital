<?php

return [

    'custom' => [
        'name' => 'Custom Section Builder',
        'recommendation' => 'Build a fully custom HTML section.',
        'view' => 'services.sections.service-custom-section',
        'icon' => 'fa-solid fa-code',
        'fields' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Section Templates Registry
    |--------------------------------------------------------------------------
    |
    | Each entry defines one template that the admin can add to a service.
    | The key (e.g. "hero") is what gets stored in `services_sections.section_type`.
    |
    | Structure:
    |   name   => Human-readable label shown in the admin "Add Section" dropdown
    |   view   => Blade view path that renders it (resources/views/services/sections/*)
    |   icon   => Bootstrap icon class (optional, for admin UI)
    |   fields => Array of editable fields, keyed by field name
    |
    | Field structure:
    |   type   => text | textarea | richtext | image | url | repeater
    |   label  => Label shown in the admin form
    |   rules  => Validation rules for this field (Laravel rule string)
    |   fields => (only for repeater) nested field definitions
    |
    */

    'hero' => [
        'name' => 'Services — Hero Banner',
        'recommendation' => 'Open a service page with a headline and CTA.',
        'view' => 'services.sections.service-hero-section',
        'icon' => 'fa-solid fa-sparkles',
        'contexts' => ['services'],
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'title' => [
                'type'  => 'text',
                'label' => 'Main Heading',
                'rules' => 'nullable|string|max:200',
            ],
            'subtitle' => [
                'type'  => 'textarea',
                'label' => 'Subheading / Description',
                'rules' => 'nullable|string|max:500',
            ],
            'background_image' => [
                'type'  => 'image',
                'label' => 'Background Image',
                'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            ],
            'cta_text' => [
                'type'  => 'text',
                'label' => 'Button Text',
                'rules' => 'nullable|string|max:50',
            ],
            'cta_link' => [
                'type'  => 'url',
                'label' => 'Button Link',
                'rules' => 'nullable|string|max:500',
            ],
        ],
    ],

    'features' => [
        'name' => 'Features Grid',
        'recommendation' => 'Showcase key features or benefits.',
        'view' => 'services.sections.service-features-section',
        'icon' => 'fa-solid fa-grip',
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'heading' => [
                'type'  => 'text',
                'label' => 'Section Heading',
                'rules' => 'nullable|string|max:200',
            ],
            'subheading' => [
                'type'  => 'textarea',
                'label' => 'Section Subheading',
                'rules' => 'nullable|string|max:500',
            ],
            'items' => [
                'type'   => 'repeater',
                'label'  => 'Feature Items',
                'rules'  => 'nullable|array',
                'fields' => [
                    'icon' => [
                        'type'  => 'text',
                        'label' => 'Icon (Bootstrap class, e.g. bi bi-star)',
                    ],
                    'image' => [
                        'type' => 'image',
                        'label' => 'Optional feature image',
                        'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
                    ],
                    'title' => [
                        'type'  => 'text',
                        'label' => 'Item Title',
                    ],
                    'description' => [
                        'type'  => 'textarea',
                        'label' => 'Item Description',
                    ],
                ],
            ],
        ],
    ],

    'image_text' => [
        'name' => 'Image + Text',
        'recommendation' => 'Pair an image with explanatory copy.',
        'view' => 'services.sections.service-image-text-section',
        'icon' => 'fa-regular fa-image',
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'heading' => [
                'type'  => 'text',
                'label' => 'Heading',
                'rules' => 'nullable|string|max:200',
            ],
            'body' => [
                'type'  => 'richtext',
                'label' => 'Body Content',
                'rules' => 'nullable|string',
            ],
            'image' => [
                'type'  => 'image',
                'label' => 'Image',
                'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            ],
            'image_alt' => [
                'type' => 'text', 'label' => 'Image alternative text', 'rules' => 'nullable|string|max:200',
            ],
            'image_position' => [
                'type'    => 'select',
                'label'   => 'Image Position',
                'rules'   => 'nullable|in:left,right',
                'options' => [
                    'left'  => 'Image on Left',
                    'right' => 'Image on Right',
                ],
            ],
            'cta_text' => [
                'type'  => 'text',
                'label' => 'Button Text (optional)',
                'rules' => 'nullable|string|max:50',
            ],
            'cta_link' => [
                'type'  => 'url',
                'label' => 'Button Link (optional)',
                'rules' => 'nullable|string|max:500',
            ],
        ],
    ],

    'rich_text' => [
        'name' => 'Rich Text Block',
        'recommendation' => 'Add formatted supporting or editorial copy.',
        'view' => 'services.sections.service-rich-text-section',
        'icon' => 'fa-solid fa-align-left',
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'heading' => [
                'type'  => 'text',
                'label' => 'Heading',
                'rules' => 'nullable|string|max:200',
            ],
            'body' => [
                'type'  => 'richtext',
                'label' => 'Body Content',
                'rules' => 'nullable|string',
            ],
        ],
    ],

    'cta' => [
        'name' => 'Call to Action',
        'recommendation' => 'Prompt a contact or other next step.',
        'view' => 'services.sections.service-cta-section',
        'icon' => 'fa-solid fa-bullhorn',
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'heading' => [
                'type'  => 'text',
                'label' => 'Heading',
                'rules' => 'nullable|string|max:200',
            ],
            'description' => [
                'type'  => 'textarea',
                'label' => 'Description',
                'rules' => 'nullable|string|max:500',
            ],
            'background_image' => [
                'type' => 'image',
                'label' => 'Optional background image',
                'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            ],
            'button_text' => [
                'type'  => 'text',
                'label' => 'Button Text',
                'rules' => 'nullable|string|max:50',
            ],
            'button_link' => [
                'type'  => 'url',
                'label' => 'Button Link',
                'rules' => 'nullable|string|max:500',
            ],
        ],
    ],

    'faq' => [
        'name' => 'Frequently Asked Questions',
        'recommendation' => 'Answer common questions near page end.',
        'view' => 'services.sections.service-faq-section',
        'icon' => 'fa-regular fa-circle-question',
        'fields' => [
            'eyebrow' => [
                'type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100',
            ],
            'heading' => [
                'type' => 'text', 'label' => 'Section Heading', 'rules' => 'nullable|string|max:200',
            ],
            'subheading' => [
                'type' => 'textarea', 'label' => 'Section Intro', 'rules' => 'nullable|string|max:500',
            ],
            'items' => [
                'type' => 'repeater',
                'label' => 'Questions and Answers',
                'rules' => 'nullable|array|max:12',
                'fields' => [
                    'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'nullable|string|max:300'],
                    'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'nullable|string|max:3000'],
                ],
            ],
        ],
    ],

    'seo_hero' => [
        'name' => 'SEO — Hero', 'recommendation' => 'Lead a focused service landing page.', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-sparkles',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Main heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Supporting copy', 'rules' => 'nullable|string|max:700'],
            'hero_image' => ['type' => 'image', 'label' => 'Optional hero image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
            'hero_image_alt' => ['type' => 'text', 'label' => 'Hero image alternative text', 'rules' => 'nullable|string|max:200'],
            'button_text' => ['type' => 'text', 'label' => 'Primary button', 'rules' => 'nullable|string|max:70'],
            'button_link' => ['type' => 'text', 'label' => 'Primary link', 'rules' => 'nullable|string|max:500'],
            'items' => ['type' => 'repeater', 'label' => 'Proof points', 'rules' => 'nullable|array|max:4', 'fields' => [
                'value' => ['type' => 'text', 'label' => 'Value', 'rules' => 'nullable|string|max:30'],
                'label' => ['type' => 'text', 'label' => 'Label', 'rules' => 'nullable|string|max:70'],
            ]],
        ],
    ],
    'seo_proof' => [
        'name' => 'SEO — Proof Bar', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-award',
        'recommendation' => 'Show metrics, credentials, or trust signals.',
        'fields' => [
            'heading' => ['type' => 'text', 'label' => 'Intro', 'rules' => 'nullable|string|max:160'],
            'items' => ['type' => 'repeater', 'label' => 'Proof points', 'rules' => 'nullable|array|max:4', 'fields' => [
                'value' => ['type' => 'text', 'label' => 'Value', 'rules' => 'nullable|string|max:40'],
                'label' => ['type' => 'text', 'label' => 'Label', 'rules' => 'nullable|string|max:80'],
            ]],
        ],
    ],
    'seo_audit' => [
        'name' => 'SEO — Opportunity Audit', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-magnifying-glass-chart',
        'recommendation' => 'Explain gaps, findings, or opportunities.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Copy', 'rules' => 'nullable|string|max:1000'],
            'items' => ['type' => 'repeater', 'label' => 'Opportunity cards', 'rules' => 'nullable|array|max:4', 'fields' => [
                'image' => ['type' => 'image', 'label' => 'Optional card image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:100'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_services' => [
        'name' => 'SEO — Service Cards', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-layer-group',
        'recommendation' => 'Present service offerings in cards.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:700'],
            'items' => ['type' => 'repeater', 'label' => 'Services', 'rules' => 'nullable|array|max:6', 'fields' => [
                'icon' => ['type' => 'text', 'label' => 'Icon class', 'rules' => 'nullable|string|max:80'],
                'image' => ['type' => 'image', 'label' => 'Optional service image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:100'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_process' => [
        'name' => 'SEO — Process Timeline', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-route',
        'recommendation' => 'Explain a process in ordered steps.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:700'],
            'items' => ['type' => 'repeater', 'label' => 'Steps', 'rules' => 'nullable|array|max:5', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Step title', 'rules' => 'nullable|string|max:100'],
                'description' => ['type' => 'textarea', 'label' => 'Step detail', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_intent' => [
        'name' => 'SEO — Search Intent', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-crosshairs',
        'recommendation' => 'Match search intents to your solutions.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:700'],
            'items' => ['type' => 'repeater', 'label' => 'Intent examples', 'rules' => 'nullable|array|max:4', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Intent', 'rules' => 'nullable|string|max:70'],
                'description' => ['type' => 'textarea', 'label' => 'Example searches', 'rules' => 'nullable|string|max:250'],
            ]],
        ],
    ],
    'seo_technical' => [
        'name' => 'SEO — Technical Bento', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-screwdriver-wrench',
        'recommendation' => 'Summarize technical checks or capabilities.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:700'],
            'items' => ['type' => 'repeater', 'label' => 'Technical checks', 'rules' => 'nullable|array|max:5', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Check', 'rules' => 'nullable|string|max:90'],
                'description' => ['type' => 'textarea', 'label' => 'Why it matters', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_local' => [
        'name' => 'SEO — Local Search', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-location-dot',
        'recommendation' => 'Highlight local search and location coverage.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Copy', 'rules' => 'nullable|string|max:1000'],
            'items' => ['type' => 'repeater', 'label' => 'Local focus areas', 'rules' => 'nullable|array|max:4', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Focus area', 'rules' => 'nullable|string|max:90'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_content' => [
        'name' => 'SEO — Content Studio', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-pen-nib',
        'recommendation' => 'Show content strategy and editorial principles.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'intro' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:700'],
            'banner_image' => ['type' => 'image', 'label' => 'Principle banner image'],
            'banner_image_alt' => ['type' => 'text', 'label' => 'Banner image description', 'default' => 'Helpful beats hollow content banner', 'rules' => 'nullable|string|max:200'],
            'banner_text' => ['type' => 'text', 'label' => 'Text shown when no banner image is set', 'rules' => 'nullable|string|max:100'],
            'principle_heading' => ['type' => 'text', 'label' => 'Banner heading', 'default' => 'Make every page earn its place.', 'rules' => 'nullable|string|max:200'],
            'principle_description' => ['type' => 'textarea', 'label' => 'Banner description', 'default' => 'Answer a real question with clarity, depth, and a next step that feels natural.', 'rules' => 'nullable|string|max:700'],
            'demo_button_text' => ['type' => 'text', 'label' => 'Optional demo button', 'rules' => 'nullable|string|max:70'],
            'demo_button_link' => ['type' => 'text', 'label' => 'Demo button link', 'rules' => 'nullable|string|max:500'],
            'items' => ['type' => 'repeater', 'label' => 'Content practices', 'rules' => 'nullable|array|max:12', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Practice', 'rules' => 'nullable|string|max:90'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:300'],
            ]],
        ],
    ],
    'seo_results' => [
        'name' => 'SEO — Results Story', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-chart-line',
        'recommendation' => 'Present outcomes, case results, or metrics.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Story', 'rules' => 'nullable|string|max:1000'],
            'items' => ['type' => 'repeater', 'label' => 'Outcome metrics', 'rules' => 'nullable|array|max:4', 'fields' => [
                'value' => ['type' => 'text', 'label' => 'Metric', 'rules' => 'nullable|string|max:30'],
                'label' => ['type' => 'text', 'label' => 'What it represents', 'rules' => 'nullable|string|max:90'],
            ]],
        ],
    ],
    'seo_faq' => [
        'name' => 'SEO — FAQ', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-regular fa-circle-question',
        'recommendation' => 'Answer targeted service or SEO questions.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Intro', 'rules' => 'nullable|string|max:500'],
            'items' => ['type' => 'repeater', 'label' => 'Questions and answers', 'rules' => 'nullable|array|max:12', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Question', 'rules' => 'nullable|string|max:300'],
                'description' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'nullable|string|max:3000'],
            ]],
        ],
    ],
    'seo_cta' => [
        'name' => 'SEO — Closing CTA', 'view' => 'services.sections.service-section-layout', 'icon' => 'fa-solid fa-bullhorn',
        'recommendation' => 'Close a landing page with a clear CTA.',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Supporting copy', 'rules' => 'nullable|string|max:700'],
            'button_text' => ['type' => 'text', 'label' => 'Button text', 'rules' => 'nullable|string|max:70'],
            'button_link' => ['type' => 'text', 'label' => 'Button link', 'rules' => 'nullable|string|max:500'],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Home Page & Industry Pattern Library
    |--------------------------------------------------------------------------
    | Reusable equivalents of the live home page and industry page layouts.
    | These are available to both the service/page editor and the industry
    | editor, except the hero layouts which stay page-type specific.
    |
    */

    'home_pillars' => [
        'name' => 'Home — Pillar Grid',
        'recommendation' => 'Highlight your homepage value pillars.',
        'view' => 'services.sections.service-home-pillars',
        'icon' => 'fa-solid fa-table-cells-large',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Section heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Section intro', 'rules' => 'nullable|string|max:600'],
            'items' => ['type' => 'repeater', 'label' => 'Pillar cards', 'rules' => 'nullable|array|max:12', 'fields' => [
                'image' => ['type' => 'image', 'label' => 'Card image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'icon' => ['type' => 'text', 'label' => 'Icon class', 'rules' => 'nullable|string|max:80'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:120'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:400'],
                'kpi' => ['type' => 'text', 'label' => 'KPI / proof line', 'rules' => 'nullable|string|max:120'],
            ]],
        ],
    ],

    'home_services' => [
        'name' => 'Home — Solutions Showcase',
        'recommendation' => 'Showcase services on the homepage.',
        'view' => 'services.sections.service-home-services',
        'icon' => 'fa-solid fa-layer-group',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Section heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Section intro', 'rules' => 'nullable|string|max:600'],
            'items' => ['type' => 'repeater', 'label' => 'Solution cards', 'rules' => 'nullable|array|max:9', 'fields' => [
                'image' => ['type' => 'image', 'label' => 'Card image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'icon' => ['type' => 'text', 'label' => 'Badge icon class', 'rules' => 'nullable|string|max:80'],
                'badge' => ['type' => 'text', 'label' => 'Floating badge label', 'rules' => 'nullable|string|max:60'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:120'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:400'],
                'tags' => ['type' => 'text', 'label' => 'Tags (comma separated)', 'rules' => 'nullable|string|max:180'],
                'link' => ['type' => 'text', 'label' => 'Card link', 'rules' => 'nullable|string|max:500'],
                'link_text' => ['type' => 'text', 'label' => 'Card link label', 'rules' => 'nullable|string|max:60'],
            ]],
        ],
    ],

    'home_trust' => [
        'name' => 'Home — Trust Stack',
        'recommendation' => 'Present credentials and trust signals.',
        'view' => 'services.sections.service-home-trust',
        'icon' => 'fa-solid fa-shield-halved',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Section heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Section intro', 'rules' => 'nullable|string|max:600'],
            'items' => ['type' => 'repeater', 'label' => 'Trust cards', 'rules' => 'nullable|array|max:8', 'fields' => [
                'image' => ['type' => 'image', 'label' => 'Card image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'icon' => ['type' => 'text', 'label' => 'Kicker icon class', 'rules' => 'nullable|string|max:80'],
                'kicker' => ['type' => 'text', 'label' => 'Kicker label', 'rules' => 'nullable|string|max:80'],
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:140'],
                'accent' => ['type' => 'text', 'label' => 'Title accent', 'rules' => 'nullable|string|max:140'],
                'deliverables' => ['type' => 'textarea', 'label' => 'Deliverables (one per line)', 'rules' => 'nullable|string|max:1200'],
                'link' => ['type' => 'text', 'label' => 'Action link', 'rules' => 'nullable|string|max:500'],
                'link_text' => ['type' => 'text', 'label' => 'Action label', 'rules' => 'nullable|string|max:80'],
                'badge' => ['type' => 'text', 'label' => 'Trust badge', 'rules' => 'nullable|string|max:80'],
                'pill_top' => ['type' => 'text', 'label' => 'Image pill (top)', 'rules' => 'nullable|string|max:80'],
                'pill_bottom' => ['type' => 'text', 'label' => 'Image pill (bottom)', 'rules' => 'nullable|string|max:80'],
            ]],
        ],
    ],

    'home_comparison' => [
        'name' => 'Home — Comparison Matrix',
        'recommendation' => 'Compare your offer with alternatives.',
        'view' => 'services.sections.service-home-comparison',
        'icon' => 'fa-solid fa-scale-balanced',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Section heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Section intro', 'rules' => 'nullable|string|max:600'],
            'retro_title' => ['type' => 'text', 'label' => 'Retrotech column title', 'rules' => 'nullable|string|max:100'],
            'retro_subtitle' => ['type' => 'text', 'label' => 'Retrotech column subtitle', 'rules' => 'nullable|string|max:120'],
            'retro_badge' => ['type' => 'text', 'label' => 'Retrotech column badge', 'rules' => 'nullable|string|max:60'],
            'typical_title' => ['type' => 'text', 'label' => 'Typical agency column title', 'rules' => 'nullable|string|max:100'],
            'typical_subtitle' => ['type' => 'text', 'label' => 'Typical agency column subtitle', 'rules' => 'nullable|string|max:120'],
            'items' => ['type' => 'repeater', 'label' => 'Comparison rows', 'rules' => 'nullable|array|max:12', 'fields' => [
                'icon' => ['type' => 'text', 'label' => 'Dimension icon class', 'rules' => 'nullable|string|max:80'],
                'dimension' => ['type' => 'text', 'label' => 'Delivery dimension', 'rules' => 'nullable|string|max:100'],
                'dimension_desc' => ['type' => 'text', 'label' => 'Dimension description', 'rules' => 'nullable|string|max:120'],
                'retro_status' => ['type' => 'text', 'label' => 'Retrotech status', 'rules' => 'nullable|string|max:160'],
                'retro_detail' => ['type' => 'textarea', 'label' => 'Retrotech detail', 'rules' => 'nullable|string|max:400'],
                'typical_status' => ['type' => 'text', 'label' => 'Typical agency status', 'rules' => 'nullable|string|max:160'],
                'typical_detail' => ['type' => 'textarea', 'label' => 'Typical agency detail', 'rules' => 'nullable|string|max:400'],
            ]],
        ],
    ],

    'home_blog' => [
        'name' => 'Home — News & Articles',
        'recommendation' => 'Feature recent articles on the homepage.',
        'view' => 'services.sections.service-home-blog',
        'icon' => 'fa-regular fa-newspaper',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Section heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Section intro', 'rules' => 'nullable|string|max:600'],
            'items' => ['type' => 'repeater', 'label' => 'Article cards', 'rules' => 'nullable|array|max:9', 'fields' => [
                'image' => ['type' => 'image', 'label' => 'Article image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
                'category' => ['type' => 'text', 'label' => 'Category', 'rules' => 'nullable|string|max:60'],
                'date' => ['type' => 'text', 'label' => 'Date label', 'rules' => 'nullable|string|max:60'],
                'read_time' => ['type' => 'text', 'label' => 'Read time label', 'rules' => 'nullable|string|max:40'],
                'title' => ['type' => 'text', 'label' => 'Article title', 'rules' => 'nullable|string|max:200'],
                'excerpt' => ['type' => 'textarea', 'label' => 'Excerpt', 'rules' => 'nullable|string|max:400'],
                'link' => ['type' => 'text', 'label' => 'Article link', 'rules' => 'nullable|string|max:500'],
                'link_text' => ['type' => 'text', 'label' => 'Link label', 'rules' => 'nullable|string|max:60'],
            ]],
        ],
    ],

    'home_faq' => [
        'name' => 'Home — FAQ Split',
        'recommendation' => 'Answer common homepage visitor questions.',
        'view' => 'services.sections.service-home-faq',
        'icon' => 'fa-regular fa-circle-question',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Support desk heading', 'rules' => 'nullable|string|max:200'],
            'accent' => ['type' => 'text', 'label' => 'Heading accent (highlighted text)', 'rules' => 'nullable|string|max:200'],
            'subheading' => ['type' => 'textarea', 'label' => 'Support desk intro', 'rules' => 'nullable|string|max:600'],
            'help_title' => ['type' => 'text', 'label' => 'Help card title', 'rules' => 'nullable|string|max:120'],
            'help_subtitle' => ['type' => 'text', 'label' => 'Help card subtitle', 'rules' => 'nullable|string|max:120'],
            'help_description' => ['type' => 'textarea', 'label' => 'Help card description', 'rules' => 'nullable|string|max:400'],
            'help_button_text' => ['type' => 'text', 'label' => 'Primary help button label', 'rules' => 'nullable|string|max:60'],
            'help_button_link' => ['type' => 'text', 'label' => 'Primary help button link', 'rules' => 'nullable|string|max:500'],
            'help_secondary_text' => ['type' => 'text', 'label' => 'Secondary help link label', 'rules' => 'nullable|string|max:60'],
            'help_secondary_link' => ['type' => 'text', 'label' => 'Secondary help link URL', 'rules' => 'nullable|string|max:500'],
            'help_trust' => ['type' => 'textarea', 'label' => 'Trust points (one per line)', 'rules' => 'nullable|string|max:400'],
            'items' => ['type' => 'repeater', 'label' => 'Questions and answers', 'rules' => 'nullable|array|max:12', 'fields' => [
                'category' => ['type' => 'text', 'label' => 'Category tag', 'rules' => 'nullable|string|max:60'],
                'question' => ['type' => 'text', 'label' => 'Question', 'rules' => 'nullable|string|max:300'],
                'answer' => ['type' => 'textarea', 'label' => 'Answer', 'rules' => 'nullable|string|max:3000'],
            ]],
        ],
    ],

    'industry_intro' => [
        'name' => 'Industry — Sector Overview',
        'recommendation' => 'Introduce sector needs and your solution.',
        'view' => 'services.sections.service-industry-intro',
        'icon' => 'fa-solid fa-book-open',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Heading', 'rules' => 'nullable|string|max:200'],
            'body' => ['type' => 'textarea', 'label' => 'Overview copy', 'rules' => 'nullable|string|max:2000'],
            'image' => ['type' => 'image', 'label' => 'Overview image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
            'icon' => ['type' => 'text', 'label' => 'Image placeholder icon class', 'rules' => 'nullable|string|max:80'],
            'note_title' => ['type' => 'text', 'label' => 'Caption card title', 'rules' => 'nullable|string|max:120'],
            'note_text' => ['type' => 'textarea', 'label' => 'Caption card text', 'rules' => 'nullable|string|max:300'],
            'link_text' => ['type' => 'text', 'label' => 'Inline link label', 'rules' => 'nullable|string|max:80'],
            'link_url' => ['type' => 'text', 'label' => 'Inline link URL', 'rules' => 'nullable|string|max:500'],
        ],
    ],

    'industry_reasons' => [
        'name' => 'Industry — Why Retrotech',
        'recommendation' => 'Explain why your offer fits this sector.',
        'view' => 'services.sections.service-industry-reasons',
        'icon' => 'fa-solid fa-award',
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow', 'rules' => 'nullable|string|max:100'],
            'heading' => ['type' => 'text', 'label' => 'Sticky aside heading', 'rules' => 'nullable|string|max:200'],
            'description' => ['type' => 'textarea', 'label' => 'Sticky aside intro', 'rules' => 'nullable|string|max:800'],
            'items' => ['type' => 'repeater', 'label' => 'Differentiation pillars', 'rules' => 'nullable|array|max:12', 'fields' => [
                'title' => ['type' => 'text', 'label' => 'Title', 'rules' => 'nullable|string|max:140'],
                'description' => ['type' => 'textarea', 'label' => 'Description', 'rules' => 'nullable|string|max:500'],
            ]],
        ],
    ],

    'industry_hero' => [
        'name' => 'Industry — Hero Banner',
        'recommendation' => 'Open an industry landing page.',
        'view' => 'services.sections.service-industry-hero',
        'icon' => 'fa-solid fa-building-columns',
        'contexts' => ['industries'],
        'fields' => [
            'eyebrow' => ['type' => 'text', 'label' => 'Eyebrow / pill text', 'rules' => 'nullable|string|max:100'],
            'title' => ['type' => 'text', 'label' => 'Main heading', 'rules' => 'nullable|string|max:200'],
            'description' => ['type' => 'textarea', 'label' => 'Supporting copy', 'rules' => 'nullable|string|max:700'],
            'image' => ['type' => 'image', 'label' => 'Hero image', 'rules' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120'],
            'icon' => ['type' => 'text', 'label' => 'Icon class', 'rules' => 'nullable|string|max:80'],
            'tag_label' => ['type' => 'text', 'label' => 'Image tag label', 'rules' => 'nullable|string|max:80'],
            'tag_title' => ['type' => 'text', 'label' => 'Image tag title', 'rules' => 'nullable|string|max:120'],
            'primary_text' => ['type' => 'text', 'label' => 'Primary button label', 'rules' => 'nullable|string|max:60'],
            'primary_link' => ['type' => 'text', 'label' => 'Primary button link', 'rules' => 'nullable|string|max:500'],
            'secondary_text' => ['type' => 'text', 'label' => 'Secondary button label', 'rules' => 'nullable|string|max:60'],
            'secondary_link' => ['type' => 'text', 'label' => 'Secondary button link', 'rules' => 'nullable|string|max:500'],
            'index_label' => ['type' => 'text', 'label' => 'Bottom bar label', 'rules' => 'nullable|string|max:120'],
            'facts' => ['type' => 'repeater', 'label' => 'Hero facts', 'rules' => 'nullable|array|max:4', 'fields' => [
                'label' => ['type' => 'text', 'label' => 'Fact label', 'rules' => 'nullable|string|max:40'],
                'value' => ['type' => 'text', 'label' => 'Fact value', 'rules' => 'nullable|string|max:80'],
            ]],
        ],
    ],

];
