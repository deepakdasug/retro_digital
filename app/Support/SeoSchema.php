<?php

namespace App\Support;

use App\Models\Industry;
use App\Models\Service;
use Illuminate\Support\Collection;

class SeoSchema
{
    /**
     * Build a Schema.org BreadcrumbList node from [['name' => string, 'url' => string], ...].
     *
     * @param  array<int, array{name: string, url: string}>  $items
     * @return array<string, mixed>|null
     */
    public static function breadcrumbs(array $items): ?array
    {
        $items = array_values(array_filter(
            $items,
            static fn ($item): bool => is_array($item)
                && trim((string) ($item['name'] ?? '')) !== ''
                && trim((string) ($item['url'] ?? '')) !== ''
        ));

        if (count($items) < 2) {
            return null;
        }

        $elements = [];
        foreach ($items as $index => $item) {
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => trim((string) $item['name']),
                'item' => trim((string) $item['url']),
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $elements,
        ];
    }

    /**
     * Extract Schema.org Question nodes from service/industry section records.
     * Supports both `seo_faq` (`title`/`description`) and `faq` (`question`/`answer`) shapes.
     *
     * @param  iterable<int, mixed>  $sections
     * @return array<int, array<string, mixed>>
     */
    public static function faqQuestionsFromSections(iterable $sections): array
    {
        $questions = [];

        foreach ($sections as $section) {
            if (! in_array($section->section_type ?? '', ['seo_faq', 'faq', 'home_faq'], true)) {
                continue;
            }

            $items = is_array($section->content['items'] ?? null) ? $section->content['items'] : [];
            if (request()->route() && ! request()->is('admin/*')) {
                $items = PageContent::faqItems();
            }
            foreach ($items as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $question = trim((string) ($item['question'] ?? $item['title'] ?? ''));
                $answer = trim(strip_tags((string) ($item['answer'] ?? $item['description'] ?? '')));

                if ($question === '' || $answer === '') {
                    continue;
                }

                $questions[] = [
                    '@type' => 'Question',
                    'name' => $question,
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $answer,
                    ],
                ];
            }
        }

        return collect($questions)->unique('name')->values()->all();
    }

    /**
     * Build JSON-LD graphs for a Service / Webpage view.
     *
     * @return array{raw_custom: ?string, schemas: array<int, array<string, mixed>>}
     */
    public static function servicePage(Service $service): array
    {
        $baseUrl = rtrim((string) (config('seo.canonical_url') ?: config('app.url')), '/');
        $pageUrl = route('webpages.show', ['section' => $service->page_section, 'slug' => $service->slug]);
        $imageUrl = Service::resolveImageUrl($service->og_image) ?: asset('assets/images/enterprise.webp');

        $sectionIndex = match ($service->page_section) {
            'services' => ['name' => 'Services', 'url' => route('services.index')],
            'insights' => ['name' => 'Blog', 'url' => route('blog')],
            default => null,
        };

        $crumbItems = [['name' => 'Home', 'url' => route('home')]];
        if ($sectionIndex) {
            $crumbItems[] = $sectionIndex;
        }
        $crumbItems[] = ['name' => $service->display_name ?: $service->title, 'url' => $pageUrl];

        $breadcrumbSchema = static::breadcrumbs($crumbItems);

        if (! empty($service->schema_markup)) {
            return [
                'raw_custom' => trim((string) $service->schema_markup),
                'schemas' => $breadcrumbSchema ? [$breadcrumbSchema] : [],
            ];
        }

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                '@id' => $pageUrl . '#service',
                'name' => $service->title,
                'description' => $service->seoDescription(),
                'url' => $pageUrl,
                'provider' => [
                    '@type' => 'Organization',
                    '@id' => $baseUrl . '/#organization',
                    'name' => config('seo.organization.name', 'Retrotech Digital'),
                    'url' => $baseUrl . '/',
                ],
                'image' => $imageUrl,
            ],
        ];

        $activeSections = $service->sections->where('is_active', true);
        $faqItems = static::faqQuestionsFromSections($activeSections);
        if ($faqItems !== []) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqItems,
            ];
        }

        if ($breadcrumbSchema) {
            $schemas[] = $breadcrumbSchema;
        }

        return [
            'raw_custom' => null,
            'schemas' => $schemas,
        ];
    }

    /**
     * Build JSON-LD graphs for an Industry page.
     *
     * @param  Collection<int, array<string, mixed>>  $faqs
     * @return array{raw_custom: ?string, schemas: array<int, array<string, mixed>>}
     */
    public static function industryPage(
        Industry $industry,
        string $canonicalUrl,
        string $pageDescription,
        string $ogImage,
        Collection $faqs
    ): array {
        $baseUrl = rtrim((string) (config('seo.canonical_url') ?: config('app.url')), '/');
        $breadcrumbSchema = static::breadcrumbs([
            ['name' => 'Home', 'url' => route('home')],
            ['name' => 'Industries', 'url' => route('industries.index')],
            ['name' => $industry->name, 'url' => $canonicalUrl],
        ]);

        if (! empty($industry->schema_markup)) {
            return [
                'raw_custom' => trim((string) $industry->schema_markup),
                'schemas' => $breadcrumbSchema ? [$breadcrumbSchema] : [],
            ];
        }

        $schemas = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                '@id' => $canonicalUrl . '#industry-service',
                'name' => $industry->hero_title ?: $industry->name,
                'serviceType' => $industry->name . ' Technology & Digital Solutions',
                'description' => $pageDescription ?: $industry->name,
                'url' => $canonicalUrl,
                'provider' => [
                    '@type' => 'Organization',
                    '@id' => $baseUrl . '/#organization',
                    'name' => config('seo.organization.name', 'Retrotech Digital'),
                    'url' => $baseUrl . '/',
                ],
                'image' => $ogImage,
            ],
        ];

        $faqQuestions = $faqs->map(fn (array $item) => [
            '@type' => 'Question',
            'name' => $item['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => strip_tags((string) $item['answer']),
            ],
        ])->all();

        $sectionFaqQuestions = static::faqQuestionsFromSections($industry->sections->where('is_active', true));

        $allFaqQuestions = collect(array_merge($faqQuestions, $sectionFaqQuestions))->unique('name')->values()->all();
        if ($allFaqQuestions !== []) {
            $schemas[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $allFaqQuestions,
            ];
        }

        if ($breadcrumbSchema) {
            $schemas[] = $breadcrumbSchema;
        }

        return [
            'raw_custom' => null,
            'schemas' => $schemas,
        ];
    }
}
