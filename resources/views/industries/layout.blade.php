@extends('layouts.app')

@php
    use App\Models\Industry;

    $pageTitle = $industry->meta_title ?: ($industry->name . ' Solutions | Retrotech Digital');
    $pageDescription = (string) ($industry->meta_description ?: ($industry->short_description ?: ($industry->hero_description ?: ($industry->name . ' solutions by Retrotech Digital.'))));
    $canonicalUrl = $industry->canonical_url ?: route('industries.show', ['slug' => $industry->slug]);
    $ogImage = Industry::resolveImageUrl($industry->og_image ?: $industry->hero_image, 'assets/images/enterprise.webp');

    $heroImage = Industry::resolveImageUrl($industry->hero_image);
    $introImage = Industry::resolveImageUrl($industry->intro_image);
    $spotlightImage = Industry::resolveImageUrl($industry->spotlight_image);

    $features = collect($industry->features ?? [])->filter(fn ($item) => is_array($item) && (!empty($item['title']) || !empty($item['description'])))->values();
    $reasons = collect($industry->reasons ?? [])->filter(fn ($item) => is_array($item) && (!empty($item['title']) || !empty($item['description'])))->values();
    $faqs = collect($industry->faqs ?? [])->filter(fn ($item) => is_array($item) && !empty($item['question']) && !empty($item['answer']))->values();
@endphp

@section('title', $pageTitle)
@section('description', $pageDescription)
@if(!empty($industry->meta_keywords))
    @section('keywords', $industry->meta_keywords)
@endif
@section('canonical', $canonicalUrl)
@section('og_image', $ogImage)

@push('head')
    @if(!empty($industry->schema_markup))
        @php
            $rawSchema = trim($industry->schema_markup);
        @endphp
        @if(str_contains($rawSchema, '<script'))
            {!! $rawSchema !!}
        @else
            <script type="application/ld+json">{!! $rawSchema !!}</script>
        @endif
    @else
        @php
            $industrySchema = [
                '@context' => 'https://schema.org',
                '@type' => 'Service',
                '@id' => $canonicalUrl . '#industry-service',
                'name' => $industry->hero_title ?: $industry->name,
                'serviceType' => $industry->name . ' Technology & Digital Solutions',
                'description' => $pageDescription ?: $industry->name,
                'url' => $canonicalUrl,
                'provider' => [
                    '@type' => 'Organization',
                    'name' => 'Retrotech Digital',
                    'url' => url('/'),
                ],
                'image' => $ogImage,
            ];

            $faqSchema = null;
            if ($faqs->isNotEmpty()) {
                $faqSchema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'FAQPage',
                    'mainEntity' => $faqs->map(fn (array $item) => [
                        '@type' => 'Question',
                        'name' => $item['question'],
                        'acceptedAnswer' => [
                            '@type' => 'Answer',
                            'text' => strip_tags($item['answer']),
                        ],
                    ])->all(),
                ];
            }
        @endphp
        <script type="application/ld+json">@json($industrySchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
        @if($faqSchema)
            <script type="application/ld+json">@json($faqSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
        @endif
    @endif
@endpush

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/industries.css') }}?v={{ filemtime(public_path('css/industries.css')) }}">
    @if($industry->sections->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('css/seo-service.css') }}?v={{ filemtime(public_path('css/seo-service.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/seo-landing.css') }}?v={{ filemtime(public_path('css/seo-landing.css')) }}">
        <link rel="stylesheet" href="{{ asset('css/service-page-vibrant.css') }}?v={{ filemtime(public_path('css/service-page-vibrant.css')) }}">
    @endif
@endpush

@section('content')
@php
    $addedSectionsById = $industry->sections->keyBy('id');
@endphp
<main class="ind-page" data-industry-slug="{{ $industry->slug }}">
    @foreach($industry->orderedSectionTokens() as $token)
        @if(str_starts_with($token, 'builtin:'))
            @include('industries._section', [
                'industry' => $industry,
                'sectionKey' => substr($token, strlen('builtin:')),
                'heroImage' => $heroImage,
                'introImage' => $introImage,
                'spotlightImage' => $spotlightImage,
                'features' => $features,
                'reasons' => $reasons,
                'faqs' => $faqs,
                'isPreview' => false,
            ])
        @elseif(str_starts_with($token, 'section:'))
            @php($addedSection = $addedSectionsById->get((int) substr($token, strlen('section:'))))
            @if($addedSection && $addedSection->is_active)
                <div class="seo-service-page">
                    @include('services.sections.service-section', [
                        'data' => is_array($addedSection->content) ? $addedSection->content : [],
                        'section' => $addedSection,
                        'sectionType' => $addedSection->section_type,
                    ])
                </div>
            @endif
        @endif
    @endforeach

    @foreach($industry->sections as $section)
        @include('services.sections.service-section', [
            'section' => $section,
            'sectionType' => $section->section_type,
            'data' => is_array($section->content) ? $section->content : [],
            'service' => null,
        ])
    @endforeach
</main>
@endsection

@push('scripts')
    <script src="{{ asset('js/industries.js') }}?v={{ filemtime(public_path('js/industries.js')) }}"></script>
@endpush
