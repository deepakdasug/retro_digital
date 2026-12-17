@extends('services.layouts.service-editor-layout')

@section('title', $industry->name . ' Visual Editor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/industries.css') }}?v={{ filemtime(public_path('css/industries.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/service-page-vibrant.css') }}?v={{ filemtime(public_path('css/service-page-vibrant.css')) }}">
    <style>
        /* Keep hero preview compact inside admin editor without extra fixed-header clearance */
        .service-editor-preview .ind-u-hero {
            padding-top: 40px !important;
        }
        .service-editor-preview .ind-u-cap-spotlight-wrap,
        .service-editor-preview .ind-u-reasons-aside,
        .service-editor-preview .ind-u-faq-aside {
            position: static;
        }
        .service-editor-preview .ind-page {
            overflow-x: clip;
        }
        .service-editor-preview [data-ind-reveal],
        .service-editor-preview [data-ind-reveal="wipe"] .ind-u-intro-photo img {
            opacity: 1 !important;
            transform: none !important;
            clip-path: none !important;
        }
        .ind-editor-repeater-2col {
            grid-template-columns: 1fr 2fr auto;
        }
        .ind-editor-repeater-3col {
            grid-template-columns: 0.9fr 1.1fr 2fr auto;
        }
        @media (max-width: 800px) {
            .ind-editor-repeater-2col,
            .ind-editor-repeater-3col {
                grid-template-columns: 1fr;
            }
        }
    </style>
@endpush

@section('content')
<style>
    .service-save-notice {
        width: 100%;
        box-sizing: border-box;
        background: #e7f7ec;
        border: 1px solid #27623c;
        color: #14532d;
        padding: 1rem 1.5rem;
        margin-bottom: 12px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(39, 98, 60, 0.15);
        animation: slideDown 0.3s ease;
    }
    @keyframes slideDown {
        from { transform: translateY(-20px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }
    .service-save-notice p {
        margin: 0;
        font-weight: 700;
        font-size: 0.95rem;
    }
    .service-save-notice.is-dismissing {
        opacity: 0;
        transform: translateY(-12px);
        transition: opacity .25s ease, transform .25s ease;
    }
</style>
@php
    $heroImage = \App\Models\Industry::resolveImageUrl($industry->hero_image);
    $introImage = \App\Models\Industry::resolveImageUrl($industry->intro_image);
    $spotlightImage = \App\Models\Industry::resolveImageUrl($industry->spotlight_image);

    $features = collect(old('features', $industry->features ?? []))->filter(fn ($item) => is_array($item))->values();
    $reasons = collect(old('reasons', $industry->reasons ?? []))->filter(fn ($item) => is_array($item))->values();
    $faqs = collect(old('faqs', $industry->faqs ?? []))->filter(fn ($item) => is_array($item))->values();
@endphp

<header class="service-editor-topbar">
    <a class="service-editor-brand" href="{{ route('admin.dashboard', ['tab' => 'overview']) }}" aria-label="Retrotech Digital admin dashboard">
        <img src="{{ asset('assets/images/retrotech-mark.png') }}" alt="">
        <span>Retrotech Digital · Admin</span>
    </a>
    <div class="service-editor-actions">
        @include('partials.theme-controls')
        <a href="{{ route('admin.dashboard', ['tab' => 'industries']) }}">Go to admin dashboard</a>
        <a href="{{ route('admin.industries.edit', $industry) }}">Page settings</a>
        @if($industry->is_published)
            <a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" target="_blank" rel="noopener">View page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
        @endif
    </div>
</header>

<main class="service-editor-main">
    <div class="service-editor-intro">
        <div class="service-editor-intro-heading">
            <div>
                <span class="service-eyebrow">Page 2 of 2 · Industry visual editor</span>
                <h1>{{ $industry->name }}</h1>
            </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
            <button id="toggle-all-sections" type="button" class="service-toggle-all-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> <span>Collapse all</span></button>
            <span class="service-editor-section-count"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> {{ count($orderedTokens) }} sections</span>
        </div>
    </div>
    <p>Edit the industry sections below, change their order, or add another reusable layout.</p>
        <div class="service-editor-url">
            <span>Page URL</span>
            <code>/who-we-serve/{{ $industry->slug }}</code>
            @unless($industry->is_published)
                <span style="padding:3px 9px;border-radius:999px;background:#dcfce7;color:#047857;font-weight:700;font-size:.75rem;">Draft (not visible publicly)</span>
            @endunless
        </div>
        <button type="button" class="service-section-preview-button service-editor-live-page-trigger" data-open-saved-page-preview>
            <i class="fa-regular fa-eye" aria-hidden="true"></i> Preview the saved page
        </button>
        <dialog class="service-section-preview-dialog service-saved-page-dialog" data-saved-page-preview aria-label="Saved page preview">
            <div class="service-section-preview-dialog-header">
                <button type="button" class="service-section-preview-close" data-close-saved-page-preview aria-label="Close saved page preview">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>
            <div class="service-section-preview-dialog-content service-saved-page-preview-content">
                <iframe data-saved-page-preview-frame
                    data-src="{{ route('industries.show', ['slug' => $industry->slug]) }}"
                    title="Saved {{ $industry->name }} page" loading="lazy"></iframe>
            </div>
        </dialog>
    </div>

    @if($errors->any())
        <div class="service-editor-flash service-editor-content" style="border-color:#e5b9b9;background:#fff3f3;color:#8f2727">
            Some section values need attention. Review the fields below and save again.
        </div>
    @endif

    @if(session('success'))
        <div class="service-save-notice" role="status" aria-live="polite">
            <p>{{ session('success') }}</p>
        </div>
    @endif

    <form id="save-page-form" action="{{ route('admin.industries.save', $industry) }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="service-editor-content service-save-page-form">
            <span class="service-save-page-copy"><strong>Page changes</strong><small>Edits remain unsaved drafts until you click Save page.</small></span>
            <span data-save-status role="status" aria-live="polite"></span>
            <button class="service-editor-save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save page</button>
        </div>

        <div class="service-editor-stage">
            <div class="ind-page">
                @php($totalSections = count($orderedTokens))
                @foreach($orderedTokens as $index => $token)
                    @php($position = $index + 1)
                    @if(str_starts_with($token, 'builtin:'))
                        @php($sectionKey = substr($token, strlen('builtin:')))
                        @php($sectionTitle = $sectionsMeta[$sectionKey] ?? ucfirst($sectionKey))
                        <section class="service-editor-section" id="section-{{ $sectionKey }}" data-section-token="{{ $token }}">
                            <div class="service-editor-section-bar">
                                <span><i class="fa-solid fa-grip-lines" aria-hidden="true"></i> <span data-section-position>Section {{ $position }}</span> · {{ $sectionTitle }}</span>
                                <div class="service-editor-section-actions">
                                    <button class="service-editor-collapse" type="button" data-toggle-section aria-expanded="true" aria-controls="section-content-{{ $sectionKey }}">
                                        <i class="fa-solid fa-chevron-up" aria-hidden="true"></i> <span>Collapse</span>
                                    </button>
                                </div>
                            </div>

                            <div class="service-editor-section-content" id="section-content-{{ $sectionKey }}">
                                <div class="service-editor-preview">
                                    @include('industries._section', [
                                        'industry' => $industry,
                                        'sectionKey' => $sectionKey,
                                        'heroImage' => $heroImage,
                                        'introImage' => $introImage,
                                        'spotlightImage' => $spotlightImage,
                                        'features' => $features,
                                        'reasons' => $reasons,
                                        'faqs' => $faqs,
                                        'isPreview' => true,
                                    ])
                                </div>

                                <details class="service-editor-edit">
                                    <summary><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit this section</summary>
                                    <div class="service-editor-fields">
                                        <div class="service-field service-field-full">
                                            <label for="section-order-{{ $sectionKey }}">Display order</label>
                                            <input id="section-order-{{ $sectionKey }}" type="number" value="{{ $position }}" min="1" max="{{ $totalSections }}" data-section-order>
                                            <small>Position 1–{{ $totalSections }}. Other sections shift to make room.</small>
                                        </div>
                                        @switch($sectionKey)
                                        @case('hero')
                                            <div class="service-field">
                                                <label for="hero_eyebrow">Eyebrow badge</label>
                                                <input id="hero_eyebrow" name="hero_eyebrow" value="{{ old('hero_eyebrow', $industry->hero_eyebrow) }}" placeholder="{{ strtoupper($industry->name) }} SOLUTIONS">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_index_label">Bottom bar label</label>
                                                <input id="hero_index_label" name="hero_index_label" value="{{ old('hero_index_label', $industry->hero_index_label) }}" placeholder="{{ strtoupper($industry->name) }} · RETROTECH DIGITAL">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="hero_title">Main heading (H1)</label>
                                                <input id="hero_title" name="hero_title" value="{{ old('hero_title', $industry->hero_title) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="hero_description">Supporting copy</label>
                                                <textarea id="hero_description" name="hero_description">{{ old('hero_description', $industry->hero_description) }}</textarea>
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_cta_text">Primary button text</label>
                                                <input id="hero_cta_text" name="hero_cta_text" value="{{ old('hero_cta_text', $industry->hero_cta_text) }}" placeholder="Book a Consultation">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_cta_link">Primary button link</label>
                                                <input id="hero_cta_link" name="hero_cta_link" value="{{ old('hero_cta_link', $industry->hero_cta_link) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_secondary_text">Secondary button text</label>
                                                <input id="hero_secondary_text" name="hero_secondary_text" value="{{ old('hero_secondary_text', $industry->hero_secondary_text) }}" placeholder="Explore Capabilities">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_secondary_link">Secondary button target</label>
                                                <input id="hero_secondary_link" name="hero_secondary_link" value="{{ old('hero_secondary_link', $industry->hero_secondary_link) }}" placeholder="#industry-features">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_image">Hero image path or URL</label>
                                                <input id="hero_image" name="hero_image" value="{{ old('hero_image', $industry->hero_image) }}" placeholder="assets/images/...">
                                            </div>
                                            <div class="service-field">
                                                <label for="hero_image_file">Or upload hero image</label>
                                                @if($heroImage)
                                                    <img class="service-existing-image" src="{{ $heroImage }}" alt="Current hero image">
                                                @endif
                                                <input id="hero_image_file" type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('intro')
                                            <div class="service-field">
                                                <label for="intro_eyebrow">Eyebrow</label>
                                                <input id="intro_eyebrow" name="intro_eyebrow" value="{{ old('intro_eyebrow', $industry->intro_eyebrow) }}" placeholder="Sector Overview">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_heading">Overview heading</label>
                                                <input id="intro_heading" name="intro_heading" value="{{ old('intro_heading', $industry->intro_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="intro_description">Body copy (separate paragraphs with a blank line)</label>
                                                <textarea id="intro_description" name="intro_description" rows="5">{{ old('intro_description', $industry->intro_description) }}</textarea>
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_link_text">CTA link text</label>
                                                <input id="intro_link_text" name="intro_link_text" value="{{ old('intro_link_text', $industry->intro_link_text) }}">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_link_url">CTA link URL</label>
                                                <input id="intro_link_url" name="intro_link_url" value="{{ old('intro_link_url', $industry->intro_link_url) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_note_title">Floating badge title</label>
                                                <input id="intro_note_title" name="intro_note_title" value="{{ old('intro_note_title', $industry->intro_note_title) }}">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_note_text">Floating badge subtitle</label>
                                                <input id="intro_note_text" name="intro_note_text" value="{{ old('intro_note_text', $industry->intro_note_text) }}">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_image">Intro image path or URL</label>
                                                <input id="intro_image" name="intro_image" value="{{ old('intro_image', $industry->intro_image) }}" placeholder="assets/images/...">
                                            </div>
                                            <div class="service-field">
                                                <label for="intro_image_file">Or upload intro image</label>
                                                @if($introImage)
                                                    <img class="service-existing-image" src="{{ $introImage }}" alt="Current intro image">
                                                @endif
                                                <input id="intro_image_file" type="file" name="intro_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('features')
                                            <div class="service-field">
                                                <label for="features_eyebrow">Eyebrow</label>
                                                <input id="features_eyebrow" name="features_eyebrow" value="{{ old('features_eyebrow', $industry->features_eyebrow) }}" placeholder="Core Capabilities">
                                            </div>
                                            <div class="service-field">
                                                <label for="features_heading">Section heading</label>
                                                <input id="features_heading" name="features_heading" value="{{ old('features_heading', $industry->features_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="features_description">Section intro</label>
                                                <textarea id="features_description" name="features_description">{{ old('features_description', $industry->features_description) }}</textarea>
                                            </div>
                                            <div class="service-field service-field-full" data-repeater="features">
                                                <label>Capability Cards</label>
                                                <div class="service-repeater-items">
                                                    @foreach($features as $rowIndex => $item)
                                                        <div class="service-repeater-item ind-editor-repeater-3col">
                                                            <div class="service-field">
                                                                <label>Icon Class</label>
                                                                <input name="features[{{ $rowIndex }}][icon]" value="{{ data_get($item, 'icon', 'fa-solid fa-cubes') }}" placeholder="fa-solid fa-cubes">
                                                            </div>
                                                            <div class="service-field">
                                                                <label>Title</label>
                                                                <input name="features[{{ $rowIndex }}][title]" value="{{ data_get($item, 'title') }}" placeholder="Capability title">
                                                            </div>
                                                            <div class="service-field">
                                                                <label>Description</label>
                                                                <textarea name="features[{{ $rowIndex }}][description]">{{ data_get($item, 'description') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove capability"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="service-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="service-repeater-item ind-editor-repeater-3col">
                                                        <div class="service-field">
                                                            <label>Icon Class</label>
                                                            <input name="features[__INDEX__][icon]" value="fa-solid fa-cubes" placeholder="fa-solid fa-cubes">
                                                        </div>
                                                        <div class="service-field">
                                                            <label>Title</label>
                                                            <input name="features[__INDEX__][title]" placeholder="Capability title">
                                                        </div>
                                                        <div class="service-field">
                                                            <label>Description</label>
                                                            <textarea name="features[__INDEX__][description]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove capability"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('reasons')
                                            <div class="service-field">
                                                <label for="reasons_eyebrow">Eyebrow</label>
                                                <input id="reasons_eyebrow" name="reasons_eyebrow" value="{{ old('reasons_eyebrow', $industry->reasons_eyebrow) }}" placeholder="Why Retrotech Digital">
                                            </div>
                                            <div class="service-field">
                                                <label for="reasons_heading">Section heading</label>
                                                <input id="reasons_heading" name="reasons_heading" value="{{ old('reasons_heading', $industry->reasons_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="reasons_description">Section intro</label>
                                                <textarea id="reasons_description" name="reasons_description">{{ old('reasons_description', $industry->reasons_description) }}</textarea>
                                            </div>
                                            <div class="service-field service-field-full" data-repeater="reasons">
                                                <label>Solution Pillars</label>
                                                <div class="service-repeater-items">
                                                    @foreach($reasons as $rowIndex => $item)
                                                        <div class="service-repeater-item ind-editor-repeater-2col">
                                                            <div class="service-field">
                                                                <label>Title</label>
                                                                <input name="reasons[{{ $rowIndex }}][title]" value="{{ data_get($item, 'title') }}" placeholder="Solution pillar title">
                                                            </div>
                                                            <div class="service-field">
                                                                <label>Description</label>
                                                                <textarea name="reasons[{{ $rowIndex }}][description]">{{ data_get($item, 'description') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove pillar"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="service-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="service-repeater-item ind-editor-repeater-2col">
                                                        <div class="service-field">
                                                            <label>Title</label>
                                                            <input name="reasons[__INDEX__][title]" placeholder="Solution pillar title">
                                                        </div>
                                                        <div class="service-field">
                                                            <label>Description</label>
                                                            <textarea name="reasons[__INDEX__][description]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove pillar"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('spotlight')
                                            <div class="service-field">
                                                <label for="spotlight_eyebrow">Eyebrow</label>
                                                <input id="spotlight_eyebrow" name="spotlight_eyebrow" value="{{ old('spotlight_eyebrow', $industry->spotlight_eyebrow) }}" placeholder="Security & Architecture">
                                            </div>
                                            <div class="service-field">
                                                <label for="spotlight_heading">Spotlight heading</label>
                                                <input id="spotlight_heading" name="spotlight_heading" value="{{ old('spotlight_heading', $industry->spotlight_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="spotlight_description">Spotlight description</label>
                                                <textarea id="spotlight_description" name="spotlight_description">{{ old('spotlight_description', $industry->spotlight_description) }}</textarea>
                                            </div>
                                            <div class="service-field">
                                                <label for="spotlight_image">Spotlight image path or URL</label>
                                                <input id="spotlight_image" name="spotlight_image" value="{{ old('spotlight_image', $industry->spotlight_image) }}" placeholder="assets/images/certificate.webp">
                                            </div>
                                            <div class="service-field">
                                                <label for="spotlight_image_file">Or upload spotlight image</label>
                                                @if($spotlightImage)
                                                    <img class="service-existing-image" src="{{ $spotlightImage }}" alt="Current spotlight image">
                                                @endif
                                                <input id="spotlight_image_file" type="file" name="spotlight_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('faq')
                                            <div class="service-field">
                                                <label for="faq_eyebrow">Eyebrow</label>
                                                <input id="faq_eyebrow" name="faq_eyebrow" value="{{ old('faq_eyebrow', $industry->faq_eyebrow) }}" placeholder="Common Questions">
                                            </div>
                                            <div class="service-field">
                                                <label for="faq_heading">FAQ heading</label>
                                                <input id="faq_heading" name="faq_heading" value="{{ old('faq_heading', $industry->faq_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="faq_description">FAQ intro</label>
                                                <textarea id="faq_description" name="faq_description">{{ old('faq_description', $industry->faq_description) }}</textarea>
                                            </div>
                                            <div class="service-field service-field-full" data-repeater="faqs">
                                                <label>Questions &amp; Answers</label>
                                                <div class="service-repeater-items">
                                                    @foreach($faqs as $rowIndex => $item)
                                                        <div class="service-repeater-item ind-editor-repeater-2col">
                                                            <div class="service-field">
                                                                <label>Question</label>
                                                                <input name="faqs[{{ $rowIndex }}][question]" value="{{ data_get($item, 'question') }}" placeholder="Question">
                                                            </div>
                                                            <div class="service-field">
                                                                <label>Answer</label>
                                                                <textarea name="faqs[{{ $rowIndex }}][answer]">{{ data_get($item, 'answer') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove FAQ"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="service-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="service-repeater-item ind-editor-repeater-2col">
                                                        <div class="service-field">
                                                            <label>Question</label>
                                                            <input name="faqs[__INDEX__][question]" placeholder="Question">
                                                        </div>
                                                        <div class="service-field">
                                                            <label>Answer</label>
                                                            <textarea name="faqs[__INDEX__][answer]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove FAQ"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('cta')
                                            <div class="service-field">
                                                <label for="cta_eyebrow">Eyebrow</label>
                                                <input id="cta_eyebrow" name="cta_eyebrow" value="{{ old('cta_eyebrow', $industry->cta_eyebrow) }}" placeholder="Start a Conversation">
                                            </div>
                                            <div class="service-field">
                                                <label for="cta_heading">CTA heading</label>
                                                <input id="cta_heading" name="cta_heading" value="{{ old('cta_heading', $industry->cta_heading) }}">
                                            </div>
                                            <div class="service-field service-field-full">
                                                <label for="cta_description">CTA description</label>
                                                <textarea id="cta_description" name="cta_description">{{ old('cta_description', $industry->cta_description) }}</textarea>
                                            </div>
                                            <div class="service-field">
                                                <label for="cta_primary_text">Primary button text</label>
                                                <input id="cta_primary_text" name="cta_primary_text" value="{{ old('cta_primary_text', $industry->cta_primary_text) }}" placeholder="Schedule Discovery Call">
                                            </div>
                                            <div class="service-field">
                                                <label for="cta_primary_link">Primary button link</label>
                                                <input id="cta_primary_link" name="cta_primary_link" value="{{ old('cta_primary_link', $industry->cta_primary_link) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="service-field">
                                                <label for="cta_whatsapp_text">WhatsApp button text</label>
                                                <input id="cta_whatsapp_text" name="cta_whatsapp_text" value="{{ old('cta_whatsapp_text', $industry->cta_whatsapp_text) }}" placeholder="Chat on WhatsApp">
                                            </div>
                                            <div class="service-field">
                                                <label for="cta_whatsapp_link">WhatsApp link</label>
                                                <input id="cta_whatsapp_link" name="cta_whatsapp_link" value="{{ old('cta_whatsapp_link', $industry->cta_whatsapp_link) }}" placeholder="https://wa.me/919910836538">
                                            </div>
                                            @break
                                        @endswitch
                                    </div>
                                </details>
                            </div>
                        </section>
                    @elseif(str_starts_with($token, 'section:'))
                        @php($addedId = (int) substr($token, strlen('section:')))
                        @php($addedSection = $sectionsById->get($addedId))
                        @php($template = $addedSection ? ($templates[$addedSection->section_type] ?? null) : null)
                        @continue(!$addedSection || !$template)
                        @php($data = is_array($addedSection->content) ? $addedSection->content : [])
                        <section class="service-editor-section {{ $addedSection->is_active ? '' : 'is-hidden' }}" id="section-{{ $addedSection->id }}" data-section-token="{{ $token }}">
                            <div class="service-editor-section-bar">
                                <span><i class="fa-solid fa-grip-lines" aria-hidden="true"></i> <span data-section-position>Section {{ $position }}</span> · {{ $template['name'] }}{{ $addedSection->is_active ? '' : ' · Hidden from visitors' }} <em data-pending-label hidden>· Marked for removal; not live until saved</em></span>
                                <div class="service-editor-section-actions">
                                    <button class="service-editor-collapse" type="button" data-toggle-section aria-expanded="true" aria-controls="section-content-{{ $addedSection->id }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i> <span>Collapse</span></button>
                                    <button class="service-editor-remove" type="button" data-remove-section="{{ $addedSection->id }}" aria-pressed="false"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove</button>
                                </div>
                            </div>

                            <div class="service-editor-section-content" id="section-content-{{ $addedSection->id }}">
                                <div class="service-editor-preview">
                                    <div class="seo-service-page">
                                        @include('services.sections.service-section', ['data' => $data, 'section' => $addedSection, 'sectionType' => $addedSection->section_type])
                                    </div>
                                </div>

                                <details class="service-editor-edit">
                                    <summary><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit this section</summary>
                                    <div class="service-editor-fields">
                                        @include('admin.partials.reusable-section-fields', [
                                            'section' => $addedSection,
                                            'template' => $template,
                                            'data' => $data,
                                            'position' => $position,
                                            'totalSections' => $totalSections,
                                        ])
                                    </div>
                                </details>
                            </div>
                        </section>
                    @endif
                @endforeach
                <section class="service-editor-section service-editor-insertion-preview" data-insertion-preview hidden>
                    <div class="service-editor-section-bar">
                        <span><i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i> New section preview · Position <strong data-insertion-position></strong></span>
                    </div>
                    <div class="service-editor-preview seo-service-page" data-insertion-content>
                        <p class="service-editor-insertion-empty">Choose a layout, then select Preview layout to see it here.</p>
                    </div>
                </section>
            </div>
        </div>
    </form>

    @include('admin.partials.add-section-card', [
        'storeUrl' => route('admin.industries.sections.store', $industry),
        'previewUrl' => route('admin.industries.sections.preview', ['industry' => $industry, 'type' => '__template__']),
        'templates' => $templates,
        'templateContext' => 'industries',
        'newSectionPosition' => count($orderedTokens) + 1,
    ])
</main>
@endsection

@push('scripts')
<script>
    const industrySaveNotice = document.querySelector('.service-save-notice');
    if (industrySaveNotice) {
        window.setTimeout(() => {
            industrySaveNotice.classList.add('is-dismissing');
            window.setTimeout(() => industrySaveNotice.remove(), 250);
        }, 6000);
    }
</script>
@include('admin.partials.reusable-section-editor-scripts', [
    'stageContainerSelector' => '.service-editor-stage .ind-page',
    'uploadMediaUrl' => route('admin.webpages.upload_media'),
    'hasExistingFaq' => false,
])
<script src="{{ asset('js/industries.js') }}?v={{ filemtime(public_path('js/industries.js')) }}"></script>
@endpush
