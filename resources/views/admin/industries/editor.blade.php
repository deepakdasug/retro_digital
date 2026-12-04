@extends('services.layouts.service-editor-layout')

@section('title', $industry->name . ' Visual Editor')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/industries.css') }}?v={{ filemtime(public_path('css/industries.css')) }}">
    <style>
        /* Keep hero preview compact inside admin editor without extra fixed-header clearance */
        .seo-editor-preview .ind-u-hero {
            padding-top: 40px !important;
        }
        .seo-editor-preview .ind-u-cap-spotlight-wrap,
        .seo-editor-preview .ind-u-reasons-aside,
        .seo-editor-preview .ind-u-faq-aside {
            position: static;
        }
        .seo-editor-preview .ind-page {
            overflow-x: clip;
        }
        .seo-editor-preview [data-ind-reveal],
        .seo-editor-preview [data-ind-reveal="wipe"] .ind-u-intro-photo img {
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
@if(session('page_saved'))
<main class="seo-save-complete" role="status" aria-live="polite">
    <div class="seo-save-complete-card">
        <p>{{ session('success') }}</p>
        <nav class="seo-save-complete-actions" aria-label="After saving">
            <a href="{{ route('admin.dashboard', ['tab' => 'industries']) }}">Go to admin dashboard</a>
            <a href="{{ route('admin.industries.editor', $industry) }}" style="background:#fff;color:#2f6f46;">Back to visual editor</a>
            @if($industry->is_published)
                <a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" target="_blank" rel="noopener">View page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
            @endif
        </nav>
    </div>
</main>
@else
@php
    $heroImage = \App\Support\ImageUrl::resolve($industry->hero_image);
    $introImage = \App\Support\ImageUrl::resolve($industry->intro_image);
    $spotlightImage = \App\Support\ImageUrl::resolve($industry->spotlight_image);

    $features = collect(old('features', $industry->features ?? []))->filter(fn ($item) => is_array($item))->values();
    $reasons = collect(old('reasons', $industry->reasons ?? []))->filter(fn ($item) => is_array($item))->values();
    $faqs = collect(old('faqs', $industry->faqs ?? []))->filter(fn ($item) => is_array($item))->values();
@endphp

<header class="seo-editor-topbar">
    <a class="seo-editor-brand" href="{{ route('admin.dashboard', ['tab' => 'industries']) }}">
        <img src="{{ asset('assets/images/retrotech-mark.png') }}" alt="">
        <span>Retrotech Digital · Admin</span>
    </a>
    <div class="seo-editor-actions">
        <a href="{{ route('admin.industries.edit', $industry) }}">Page settings</a>
        @if($industry->is_published)
            <a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" target="_blank" rel="noopener">View live page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
        @endif
    </div>
</header>

<main class="seo-editor-main">
    <div class="seo-editor-intro">
        <div class="seo-editor-intro-heading">
            <div>
                <span class="seo-eyebrow">Page 2 of 2 · Industry visual editor</span>
                <h1>{{ $industry->name }}</h1>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <button id="toggle-all-sections" type="button" class="seo-toggle-all-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> <span>Collapse all</span></button>
                <span class="seo-editor-section-count"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> {{ count($sectionsMeta) + $industry->sections->count() }} sections</span>
            </div>
        </div>
        <p>Edit the core sections below and add reusable content sections with the section builder.</p>
        <div class="seo-editor-url">
            <span>Page URL</span>
            <code>/who-we-serve/{{ $industry->slug }}</code>
            @unless($industry->is_published)
                <span style="padding:3px 9px;border-radius:999px;background:#fff4e5;color:#9a5b00;font-weight:700;font-size:.75rem;">Draft (not visible publicly)</span>
            @endunless
        </div>
    </div>

    @if(session('success'))
        <div class="seo-editor-flash seo-editor-content" role="status" aria-live="polite">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="seo-editor-flash seo-editor-content" style="border-color:#e5b9b9;background:#fff3f3;color:#8f2727">
            Some section values need attention. Review the fields below and save again.
        </div>
    @endif

    <form id="save-page-form" action="{{ route('admin.industries.save', $industry) }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="seo-editor-content seo-save-page-form">
            <span class="seo-save-page-copy"><strong>Page changes</strong><small>Edits remain unsaved drafts until you click Save page.</small></span>
            <span data-save-status role="status" aria-live="polite"></span>
            <button class="seo-editor-save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save page</button>
        </div>

        <div class="seo-editor-stage">
            <div class="ind-page">
                @foreach($sectionsMeta as $sectionKey => $sectionTitle)
                    <section class="seo-editor-section" id="section-{{ $sectionKey }}">
                        <div class="seo-editor-section-bar">
                            <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> <span>Section {{ $loop->iteration }}</span> · {{ $sectionTitle }}</span>
                            <div class="seo-editor-section-actions">
                                <button class="seo-editor-collapse" type="button" data-toggle-section aria-expanded="true" aria-controls="section-content-{{ $sectionKey }}">
                                    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i> <span>Collapse</span>
                                </button>
                            </div>
                        </div>

                        <div class="seo-editor-section-content" id="section-content-{{ $sectionKey }}">
                            <div class="seo-editor-preview">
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

                            <details class="seo-editor-edit">
                                <summary><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit this section</summary>
                                <div class="seo-editor-fields">
                                    @switch($sectionKey)
                                        @case('hero')
                                            <div class="seo-field">
                                                <label for="hero_eyebrow">Eyebrow badge</label>
                                                <input id="hero_eyebrow" name="hero_eyebrow" value="{{ old('hero_eyebrow', $industry->hero_eyebrow) }}" placeholder="{{ strtoupper($industry->name) }} SOLUTIONS">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_index_label">Bottom bar label</label>
                                                <input id="hero_index_label" name="hero_index_label" value="{{ old('hero_index_label', $industry->hero_index_label) }}" placeholder="{{ strtoupper($industry->name) }} · RETROTECH DIGITAL">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="hero_title">Main heading (H1)</label>
                                                <input id="hero_title" name="hero_title" value="{{ old('hero_title', $industry->hero_title) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="hero_description">Supporting copy</label>
                                                <textarea id="hero_description" name="hero_description">{{ old('hero_description', $industry->hero_description) }}</textarea>
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_cta_text">Primary button text</label>
                                                <input id="hero_cta_text" name="hero_cta_text" value="{{ old('hero_cta_text', $industry->hero_cta_text) }}" placeholder="Book a Consultation">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_cta_link">Primary button link</label>
                                                <input id="hero_cta_link" name="hero_cta_link" value="{{ old('hero_cta_link', $industry->hero_cta_link) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_secondary_text">Secondary button text</label>
                                                <input id="hero_secondary_text" name="hero_secondary_text" value="{{ old('hero_secondary_text', $industry->hero_secondary_text) }}" placeholder="Explore Capabilities">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_secondary_link">Secondary button target</label>
                                                <input id="hero_secondary_link" name="hero_secondary_link" value="{{ old('hero_secondary_link', $industry->hero_secondary_link) }}" placeholder="#industry-features">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_image">Hero image path or URL</label>
                                                <input id="hero_image" name="hero_image" value="{{ old('hero_image', $industry->hero_image) }}" placeholder="assets/images/...">
                                            </div>
                                            <div class="seo-field">
                                                <label for="hero_image_file">Or upload hero image</label>
                                                @if($heroImage)
                                                    <img class="seo-existing-image" src="{{ $heroImage }}" alt="Current hero image">
                                                @endif
                                                <input id="hero_image_file" type="file" name="hero_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('intro')
                                            <div class="seo-field">
                                                <label for="intro_eyebrow">Eyebrow</label>
                                                <input id="intro_eyebrow" name="intro_eyebrow" value="{{ old('intro_eyebrow', $industry->intro_eyebrow) }}" placeholder="Sector Overview">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_heading">Overview heading</label>
                                                <input id="intro_heading" name="intro_heading" value="{{ old('intro_heading', $industry->intro_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="intro_description">Body copy (separate paragraphs with a blank line)</label>
                                                <textarea id="intro_description" name="intro_description" rows="5">{{ old('intro_description', $industry->intro_description) }}</textarea>
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_link_text">CTA link text</label>
                                                <input id="intro_link_text" name="intro_link_text" value="{{ old('intro_link_text', $industry->intro_link_text) }}">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_link_url">CTA link URL</label>
                                                <input id="intro_link_url" name="intro_link_url" value="{{ old('intro_link_url', $industry->intro_link_url) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_note_title">Floating badge title</label>
                                                <input id="intro_note_title" name="intro_note_title" value="{{ old('intro_note_title', $industry->intro_note_title) }}">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_note_text">Floating badge subtitle</label>
                                                <input id="intro_note_text" name="intro_note_text" value="{{ old('intro_note_text', $industry->intro_note_text) }}">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_image">Intro image path or URL</label>
                                                <input id="intro_image" name="intro_image" value="{{ old('intro_image', $industry->intro_image) }}" placeholder="assets/images/...">
                                            </div>
                                            <div class="seo-field">
                                                <label for="intro_image_file">Or upload intro image</label>
                                                @if($introImage)
                                                    <img class="seo-existing-image" src="{{ $introImage }}" alt="Current intro image">
                                                @endif
                                                <input id="intro_image_file" type="file" name="intro_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('features')
                                            <div class="seo-field">
                                                <label for="features_eyebrow">Eyebrow</label>
                                                <input id="features_eyebrow" name="features_eyebrow" value="{{ old('features_eyebrow', $industry->features_eyebrow) }}" placeholder="Core Capabilities">
                                            </div>
                                            <div class="seo-field">
                                                <label for="features_heading">Section heading</label>
                                                <input id="features_heading" name="features_heading" value="{{ old('features_heading', $industry->features_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="features_description">Section intro</label>
                                                <textarea id="features_description" name="features_description">{{ old('features_description', $industry->features_description) }}</textarea>
                                            </div>
                                            <div class="seo-field seo-field-full" data-repeater="features">
                                                <label>Capability Cards</label>
                                                <div class="seo-repeater-items">
                                                    @foreach($features as $rowIndex => $item)
                                                        <div class="seo-repeater-item ind-editor-repeater-3col">
                                                            <div class="seo-field">
                                                                <label>Icon Class</label>
                                                                <input name="features[{{ $rowIndex }}][icon]" value="{{ data_get($item, 'icon', 'fa-solid fa-cubes') }}" placeholder="fa-solid fa-cubes">
                                                            </div>
                                                            <div class="seo-field">
                                                                <label>Title</label>
                                                                <input name="features[{{ $rowIndex }}][title]" value="{{ data_get($item, 'title') }}" placeholder="Capability title">
                                                            </div>
                                                            <div class="seo-field">
                                                                <label>Description</label>
                                                                <textarea name="features[{{ $rowIndex }}][description]">{{ data_get($item, 'description') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove capability"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="seo-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="seo-repeater-item ind-editor-repeater-3col">
                                                        <div class="seo-field">
                                                            <label>Icon Class</label>
                                                            <input name="features[__INDEX__][icon]" value="fa-solid fa-cubes" placeholder="fa-solid fa-cubes">
                                                        </div>
                                                        <div class="seo-field">
                                                            <label>Title</label>
                                                            <input name="features[__INDEX__][title]" placeholder="Capability title">
                                                        </div>
                                                        <div class="seo-field">
                                                            <label>Description</label>
                                                            <textarea name="features[__INDEX__][description]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove capability"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('reasons')
                                            <div class="seo-field">
                                                <label for="reasons_eyebrow">Eyebrow</label>
                                                <input id="reasons_eyebrow" name="reasons_eyebrow" value="{{ old('reasons_eyebrow', $industry->reasons_eyebrow) }}" placeholder="Why Retrotech Digital">
                                            </div>
                                            <div class="seo-field">
                                                <label for="reasons_heading">Section heading</label>
                                                <input id="reasons_heading" name="reasons_heading" value="{{ old('reasons_heading', $industry->reasons_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="reasons_description">Section intro</label>
                                                <textarea id="reasons_description" name="reasons_description">{{ old('reasons_description', $industry->reasons_description) }}</textarea>
                                            </div>
                                            <div class="seo-field seo-field-full" data-repeater="reasons">
                                                <label>Solution Pillars</label>
                                                <div class="seo-repeater-items">
                                                    @foreach($reasons as $rowIndex => $item)
                                                        <div class="seo-repeater-item ind-editor-repeater-2col">
                                                            <div class="seo-field">
                                                                <label>Title</label>
                                                                <input name="reasons[{{ $rowIndex }}][title]" value="{{ data_get($item, 'title') }}" placeholder="Solution pillar title">
                                                            </div>
                                                            <div class="seo-field">
                                                                <label>Description</label>
                                                                <textarea name="reasons[{{ $rowIndex }}][description]">{{ data_get($item, 'description') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove pillar"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="seo-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="seo-repeater-item ind-editor-repeater-2col">
                                                        <div class="seo-field">
                                                            <label>Title</label>
                                                            <input name="reasons[__INDEX__][title]" placeholder="Solution pillar title">
                                                        </div>
                                                        <div class="seo-field">
                                                            <label>Description</label>
                                                            <textarea name="reasons[__INDEX__][description]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove pillar"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('spotlight')
                                            <div class="seo-field">
                                                <label for="spotlight_eyebrow">Eyebrow</label>
                                                <input id="spotlight_eyebrow" name="spotlight_eyebrow" value="{{ old('spotlight_eyebrow', $industry->spotlight_eyebrow) }}" placeholder="Security & Architecture">
                                            </div>
                                            <div class="seo-field">
                                                <label for="spotlight_heading">Spotlight heading</label>
                                                <input id="spotlight_heading" name="spotlight_heading" value="{{ old('spotlight_heading', $industry->spotlight_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="spotlight_description">Spotlight description</label>
                                                <textarea id="spotlight_description" name="spotlight_description">{{ old('spotlight_description', $industry->spotlight_description) }}</textarea>
                                            </div>
                                            <div class="seo-field">
                                                <label for="spotlight_image">Spotlight image path or URL</label>
                                                <input id="spotlight_image" name="spotlight_image" value="{{ old('spotlight_image', $industry->spotlight_image) }}" placeholder="assets/images/certificate.png">
                                            </div>
                                            <div class="seo-field">
                                                <label for="spotlight_image_file">Or upload spotlight image</label>
                                                @if($spotlightImage)
                                                    <img class="seo-existing-image" src="{{ $spotlightImage }}" alt="Current spotlight image">
                                                @endif
                                                <input id="spotlight_image_file" type="file" name="spotlight_image_file" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </div>
                                            @break

                                        @case('faq')
                                            <div class="seo-field">
                                                <label for="faq_eyebrow">Eyebrow</label>
                                                <input id="faq_eyebrow" name="faq_eyebrow" value="{{ old('faq_eyebrow', $industry->faq_eyebrow) }}" placeholder="Common Questions">
                                            </div>
                                            <div class="seo-field">
                                                <label for="faq_heading">FAQ heading</label>
                                                <input id="faq_heading" name="faq_heading" value="{{ old('faq_heading', $industry->faq_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="faq_description">FAQ intro</label>
                                                <textarea id="faq_description" name="faq_description">{{ old('faq_description', $industry->faq_description) }}</textarea>
                                            </div>
                                            <div class="seo-field seo-field-full" data-repeater="faqs">
                                                <label>Questions &amp; Answers</label>
                                                <div class="seo-repeater-items">
                                                    @foreach($faqs as $rowIndex => $item)
                                                        <div class="seo-repeater-item ind-editor-repeater-2col">
                                                            <div class="seo-field">
                                                                <label>Question</label>
                                                                <input name="faqs[{{ $rowIndex }}][question]" value="{{ data_get($item, 'question') }}" placeholder="Question">
                                                            </div>
                                                            <div class="seo-field">
                                                                <label>Answer</label>
                                                                <textarea name="faqs[{{ $rowIndex }}][answer]">{{ data_get($item, 'answer') }}</textarea>
                                                            </div>
                                                            <button type="button" data-remove-item aria-label="Remove FAQ"><i class="fa-solid fa-xmark"></i></button>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <button class="seo-editor-save" type="button" data-add-item>Add item</button>
                                                <template data-repeater-template>
                                                    <div class="seo-repeater-item ind-editor-repeater-2col">
                                                        <div class="seo-field">
                                                            <label>Question</label>
                                                            <input name="faqs[__INDEX__][question]" placeholder="Question">
                                                        </div>
                                                        <div class="seo-field">
                                                            <label>Answer</label>
                                                            <textarea name="faqs[__INDEX__][answer]"></textarea>
                                                        </div>
                                                        <button type="button" data-remove-item aria-label="Remove FAQ"><i class="fa-solid fa-xmark"></i></button>
                                                    </div>
                                                </template>
                                            </div>
                                            @break

                                        @case('cta')
                                            <div class="seo-field">
                                                <label for="cta_eyebrow">Eyebrow</label>
                                                <input id="cta_eyebrow" name="cta_eyebrow" value="{{ old('cta_eyebrow', $industry->cta_eyebrow) }}" placeholder="Start a Conversation">
                                            </div>
                                            <div class="seo-field">
                                                <label for="cta_heading">CTA heading</label>
                                                <input id="cta_heading" name="cta_heading" value="{{ old('cta_heading', $industry->cta_heading) }}">
                                            </div>
                                            <div class="seo-field seo-field-full">
                                                <label for="cta_description">CTA description</label>
                                                <textarea id="cta_description" name="cta_description">{{ old('cta_description', $industry->cta_description) }}</textarea>
                                            </div>
                                            <div class="seo-field">
                                                <label for="cta_primary_text">Primary button text</label>
                                                <input id="cta_primary_text" name="cta_primary_text" value="{{ old('cta_primary_text', $industry->cta_primary_text) }}" placeholder="Schedule Discovery Call">
                                            </div>
                                            <div class="seo-field">
                                                <label for="cta_primary_link">Primary button link</label>
                                                <input id="cta_primary_link" name="cta_primary_link" value="{{ old('cta_primary_link', $industry->cta_primary_link) }}" placeholder="/contact#contact">
                                            </div>
                                            <div class="seo-field">
                                                <label for="cta_whatsapp_text">WhatsApp button text</label>
                                                <input id="cta_whatsapp_text" name="cta_whatsapp_text" value="{{ old('cta_whatsapp_text', $industry->cta_whatsapp_text) }}" placeholder="Chat on WhatsApp">
                                            </div>
                                            <div class="seo-field">
                                                <label for="cta_whatsapp_link">WhatsApp link</label>
                                                <input id="cta_whatsapp_link" name="cta_whatsapp_link" value="{{ old('cta_whatsapp_link', $industry->cta_whatsapp_link) }}" placeholder="https://wa.me/919910836538">
                                            </div>
                                            @break
                                    @endswitch
                                </div>
                            </details>
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    </form>

    <section class="seo-editor-content" aria-labelledby="industry-add-section-heading">
        <div class="seo-add-section">
            <div class="seo-add-section-heading">
                <span class="seo-add-section-icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
                <div>
                    <h2 id="industry-add-section-heading">Add a section</h2>
                    <p>Choose a layout, fill in its fields, preview it, then add it to this industry page.</p>
                </div>
            </div>
            <form id="industry-add-section-form" action="{{ route('admin.industries.sections.store', $industry) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @if(!old('editing_section_id') && ($errors->has('section_type') || $errors->has('sort_order') || collect($errors->keys())->contains(fn ($key) => str_starts_with($key, 'content.'))))
                    <div class="seo-editor-error" role="alert">
                        <p>The section could not be added. Review the following fields and try again:</p>
                        <ul>
                            @foreach($errors->getMessages() as $key => $messages)
                                @if(in_array($key, ['section_type', 'sort_order']) || str_starts_with($key, 'content.'))
                                    @foreach($messages as $message)
                                        <li>{{ $message }}</li>
                                    @endforeach
                                @endif
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="seo-add-section-control-row seo-add-section-top-row">
                    <div class="seo-add-section-layout">
                        <label for="industry-add-section-type">Section layout</label>
                        <select id="industry-add-section-type" name="section_type" required>
                            <option value="" @selected(!old('section_type')) disabled>Choose a reusable section layout</option>
                            @foreach($sectionTemplates as $type => $template)
                                <option value="{{ $type }}" @selected(old('section_type') === $type)>{{ $template['name'] }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="seo-section-preview-button" type="button" data-industry-preview
                        data-preview-url="{{ route('admin.industries.sections.preview', ['industry' => $industry, 'type' => '__template__']) }}"
                        disabled>Preview layout</button>
                </div>
                <div class="seo-add-section-fields" data-industry-section-fields hidden aria-live="polite"></div>
                <div class="seo-add-section-control-row seo-add-section-bottom-row">
                    <div class="seo-add-section-order">
                        @php
                            $newSectionPosition = $industry->sections->count() + 1;
                        @endphp
                        <label for="industry-new-section-order">Position among added sections</label>
                        <input id="industry-new-section-order" type="number" name="sort_order" min="1" max="{{ $newSectionPosition }}" value="{{ old('sort_order', $newSectionPosition) }}" required>
                        <small>Choose 1–{{ $newSectionPosition }}. Existing added sections shift down.</small>
                    </div>
                    <div class="seo-add-section-actions">
                        <button class="seo-editor-save" type="submit" data-industry-add-submit disabled>Add section</button>
                    </div>
                </div>
                <article class="seo-editor-section seo-editor-insertion-preview" data-industry-section-preview hidden aria-live="polite">
                    <div class="seo-editor-section-bar">
                        <span><i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i> New section preview · Position <strong data-industry-insertion-position></strong></span>
                    </div>
                    <div class="seo-editor-preview" data-industry-section-preview-content>
                        <p class="seo-editor-insertion-empty">Choose a layout to preview where it will be added.</p>
                    </div>
                </article>
            </form>
        </div>
    </section>

    <section class="seo-editor-content" aria-labelledby="industry-added-sections-heading">
        <h2 id="industry-added-sections-heading">Added sections</h2>
        <div data-industry-added-sections>
            @foreach($industry->sections as $section)
                @php
                    $sectionTemplate = $sectionTemplates[$section->section_type] ?? null;
                    $sectionData = is_array($section->content) ? $section->content : [];
                @endphp
                @if($sectionTemplate)
                    <article class="seo-editor-section {{ $section->is_active ? '' : 'is-hidden' }}" style="margin-top:1rem">
                        <div class="seo-editor-section-bar">
                            <span><i class="fa-solid fa-layer-group" aria-hidden="true"></i> Added section {{ $section->sort_order }} · {{ $sectionTemplate['name'] }}{{ $section->is_active ? '' : ' · Hidden from visitors' }}</span>
                            <div class="seo-editor-section-actions">
                                <button class="seo-editor-collapse" type="button" data-toggle-section aria-expanded="true" aria-controls="industry-added-content-{{ $section->id }}">
                                    <i class="fa-solid fa-chevron-up" aria-hidden="true"></i> <span>Collapse</span>
                                </button>
                                <form action="{{ route('admin.industries.sections.destroy', [$industry, $section]) }}" method="POST" onsubmit="return confirm('Remove this section from the industry page?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="seo-editor-remove" aria-label="Remove {{ $sectionTemplate['name'] }}">
                                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove
                                    </button>
                                </form>
                            </div>
                        </div>
                        <div class="seo-editor-section-content" id="industry-added-content-{{ $section->id }}">
                            <div class="seo-editor-preview">
                                @include('services.sections.service-section', [
                                    'section' => $section,
                                    'sectionType' => $section->section_type,
                                    'data' => $sectionData,
                                    'service' => null,
                                ])
                            </div>
                            <details class="seo-editor-edit">
                                <summary><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit this section</summary>
                                @php($isSectionOldInput = (int) old('editing_section_id') === $section->id)
                                <form action="{{ route('admin.industries.sections.update', [$industry, $section]) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="editing_section_id" value="{{ $section->id }}">
                                    @if($isSectionOldInput && $errors->any())
                                        <p class="seo-editor-flash" role="alert">Some section values need attention. Review the fields and save again.</p>
                                    @endif
                                    <div class="seo-editor-fields">
                                        <div class="seo-field seo-field-full seo-visibility-field">
                                            <label class="seo-visibility-toggle">
                                                <input type="checkbox" name="is_active" value="1" @checked($isSectionOldInput ? (bool) old('is_active') : $section->is_active)>
                                                <span>Show this section to visitors</span>
                                            </label>
                                        </div>
                                        <div class="seo-field">
                                            <label for="industry-section-order-{{ $section->id }}">Display order</label>
                                            <input id="industry-section-order-{{ $section->id }}" type="number" name="sort_order" value="{{ $isSectionOldInput ? old('sort_order', $section->sort_order) : $section->sort_order }}" min="1" max="{{ $industry->sections->count() }}" required>
                                            <small>Position 1–{{ $industry->sections->count() }}. Other sections shift to make room.</small>
                                        </div>
                                        @foreach($sectionTemplate['fields'] ?? [] as $key => $field)
                                            @php($value = $isSectionOldInput ? old('content.' . $key, data_get($sectionData, $key, $field['default'] ?? '')) : data_get($sectionData, $key, $field['default'] ?? ''))
                                            @if(($field['type'] ?? '') === 'repeater')
                                                @php($items = is_array($value) ? $value : [])
                                                <div class="seo-field seo-field-full" data-repeater="industry-{{ $section->id }}-{{ $key }}">
                                                    <label>{{ $field['label'] ?? \Illuminate\Support\Str::headline($key) }}</label>
                                                    <div class="seo-repeater-items">
                                                        @foreach($items as $rowIndex => $item)
                                                            <div class="seo-repeater-item">
                                                                @foreach($field['fields'] ?? [] as $childKey => $childField)
                                                                    @php($childValue = data_get($item, $childKey, ''))
                                                                    @php($storedChildImage = data_get($sectionData, $key . '.' . $rowIndex . '.' . $childKey, ''))
                                                                    <div class="seo-field {{ in_array($childField['type'] ?? '', ['textarea', 'richtext', 'image']) ? 'seo-field-full' : '' }}">
                                                                        <label for="industry-section-{{ $section->id }}-{{ $key }}-{{ $rowIndex }}-{{ $childKey }}">{{ $childField['label'] ?? \Illuminate\Support\Str::headline($childKey) }}</label>
                                                                        @if(($childField['type'] ?? '') === 'image')
                                                                            @if($storedChildImage)
                                                                                @php($childImageSrc = str_starts_with($storedChildImage, 'http') ? $storedChildImage : asset('storage/' . $storedChildImage))
                                                                                <img class="seo-existing-image" src="{{ $childImageSrc }}" alt="Current {{ strtolower($childField['label'] ?? 'item') }}">
                                                                            @endif
                                                                            <input type="hidden" name="existing_images[{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" value="{{ $storedChildImage }}">
                                                                            <input id="industry-section-{{ $section->id }}-{{ $key }}-{{ $rowIndex }}-{{ $childKey }}" type="file" name="content[{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                                                        @elseif(($childField['type'] ?? '') === 'textarea' || ($childField['type'] ?? '') === 'richtext')
                                                                            <textarea id="industry-section-{{ $section->id }}-{{ $key }}-{{ $rowIndex }}-{{ $childKey }}" name="content[{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]">{{ $childValue }}</textarea>
                                                                        @else
                                                                            <input id="industry-section-{{ $section->id }}-{{ $key }}-{{ $rowIndex }}-{{ $childKey }}" name="content[{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" value="{{ $childValue }}">
                                                                        @endif
                                                                    </div>
                                                                @endforeach
                                                                <button type="button" data-remove-item aria-label="Remove item"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    <button class="seo-editor-save" type="button" data-add-item>Add item</button>
                                                    <template data-repeater-template>
                                                        <div class="seo-repeater-item">
                                                            @foreach($field['fields'] ?? [] as $childKey => $childField)
                                                                <div class="seo-field {{ in_array($childField['type'] ?? '', ['textarea', 'richtext', 'image']) ? 'seo-field-full' : '' }}">
                                                                    <label>{{ $childField['label'] ?? \Illuminate\Support\Str::headline($childKey) }}</label>
                                                                    @if(($childField['type'] ?? '') === 'image')
                                                                        <input type="hidden" name="existing_images[{{ $key }}][__INDEX__][{{ $childKey }}]" value="">
                                                                        <input type="file" name="content[{{ $key }}][__INDEX__][{{ $childKey }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                                                    @elseif(($childField['type'] ?? '') === 'textarea' || ($childField['type'] ?? '') === 'richtext')
                                                                        <textarea name="content[{{ $key }}][__INDEX__][{{ $childKey }}]"></textarea>
                                                                    @else
                                                                        <input name="content[{{ $key }}][__INDEX__][{{ $childKey }}]">
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                            <button type="button" data-remove-item aria-label="Remove item"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                                        </div>
                                                    </template>
                                                </div>
                                            @else
                                                <div class="seo-field {{ in_array($field['type'] ?? '', ['textarea', 'richtext', 'image']) ? 'seo-field-full' : '' }}">
                                                    <label for="industry-section-{{ $section->id }}-{{ $key }}">{{ $field['label'] ?? \Illuminate\Support\Str::headline($key) }}</label>
                                                    @if(($field['type'] ?? '') === 'image')
                                                        @php($storedImage = data_get($sectionData, $key, ''))
                                                        @if($storedImage)
                                                            @php($imageSrc = str_starts_with($storedImage, 'http') ? $storedImage : asset('storage/' . $storedImage))
                                                            <img class="seo-existing-image" src="{{ $imageSrc }}" alt="Current section image">
                                                        @endif
                                                        <input type="hidden" name="existing_images[{{ $key }}]" value="{{ $storedImage }}">
                                                        <input id="industry-section-{{ $section->id }}-{{ $key }}" type="file" name="content[{{ $key }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                                    @elseif(($field['type'] ?? '') === 'select')
                                                        <select id="industry-section-{{ $section->id }}-{{ $key }}" name="content[{{ $key }}]">
                                                            @foreach($field['options'] ?? [] as $option => $label)
                                                                <option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $label }}</option>
                                                            @endforeach
                                                        </select>
                                                    @elseif(in_array($field['type'] ?? '', ['textarea', 'richtext']))
                                                        <textarea id="industry-section-{{ $section->id }}-{{ $key }}" name="content[{{ $key }}]">{{ $value }}</textarea>
                                                    @else
                                                        <input id="industry-section-{{ $section->id }}-{{ $key }}" name="content[{{ $key }}]" value="{{ $value }}">
                                                    @endif
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                    <button class="seo-editor-save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save section</button>
                                </form>
                            </details>
                        </div>
                    </article>
                @endif
            @endforeach
        </div>
    </section>
</main>
@endif
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-repeater]').forEach((group) => {
    const list = group.querySelector('.seo-repeater-items');
    const template = group.querySelector('[data-repeater-template]');
    let nextIndex = list?.querySelectorAll('.seo-repeater-item').length || 0;

    group.querySelector('[data-add-item]')?.addEventListener('click', () => {
        if (!list || !template) return;
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex++));
    });

    group.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-item]')) {
            event.target.closest('.seo-repeater-item')?.remove();
        }
    });
});

document.querySelectorAll('[data-toggle-section]').forEach((button) => {
    button.addEventListener('click', () => {
        const section = button.closest('.seo-editor-section');
        const collapsed = section?.classList.toggle('is-collapsed');
        button.setAttribute('aria-expanded', String(!collapsed));
        button.querySelector('span').textContent = collapsed ? 'Expand' : 'Collapse';
        button.querySelector('i').className = collapsed ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-up';
    });
});

const toggleAllBtn = document.getElementById('toggle-all-sections');
if (toggleAllBtn) {
    let allCollapsed = false;
    toggleAllBtn.addEventListener('click', () => {
        allCollapsed = !allCollapsed;
        document.querySelectorAll('.seo-editor-section').forEach((sec) => {
            sec.classList.toggle('is-collapsed', allCollapsed);
            const btn = sec.querySelector('[data-toggle-section]');
            if (btn) {
                btn.setAttribute('aria-expanded', String(!allCollapsed));
                const span = btn.querySelector('span');
                if (span) span.textContent = allCollapsed ? 'Expand' : 'Collapse';
                const icon = btn.querySelector('i');
                if (icon) icon.className = allCollapsed ? 'fa-solid fa-chevron-down' : 'fa-solid fa-chevron-up';
            }
        });
        toggleAllBtn.innerHTML = allCollapsed
            ? '<i class="fa-solid fa-expand" aria-hidden="true"></i> <span>Expand all</span>'
            : '<i class="fa-solid fa-compress" aria-hidden="true"></i> <span>Collapse all</span>';
    });
}

const savePageForm = document.getElementById('save-page-form');
savePageForm?.addEventListener('submit', () => {
    const saveStatus = savePageForm.querySelector('[data-save-status]');
    if (saveStatus) saveStatus.textContent = 'Saving your page…';
});

const industryAddSectionForm = document.getElementById('industry-add-section-form');
const industrySectionType = document.getElementById('industry-add-section-type');
const industrySectionFields = industryAddSectionForm?.querySelector('[data-industry-section-fields]');
const industrySectionSubmit = industryAddSectionForm?.querySelector('[data-industry-add-submit]');
const industrySectionPreviewButton = industryAddSectionForm?.querySelector('[data-industry-preview]');
const industrySectionPreview = industryAddSectionForm?.querySelector('[data-industry-section-preview]');
const industrySectionPreviewContent = industrySectionPreview?.querySelector('[data-industry-section-preview-content]');
const industrySectionPosition = industryAddSectionForm?.querySelector('[name="sort_order"]');
const industrySectionPositionLabel = industrySectionPreview?.querySelector('[data-industry-insertion-position]');
const industrySectionOldType = @json(old('section_type'));
const industrySectionOldContent = @json(old('content', []));
let industrySectionFieldId = 0;
let industryPreviewRequest = 0;

const placeIndustryInsertionPreview = () => {
    const container = document.querySelector('[data-industry-added-sections]');
    if (!container || !industrySectionPreview || !industrySectionPosition) return;

    const sections = Array.from(container.querySelectorAll(':scope > .seo-editor-section:not([data-industry-section-preview])'));
    const position = Math.max(1, Math.min(sections.length + 1, Number(industrySectionPosition.value || sections.length + 1)));
    industrySectionPosition.value = position;
    industrySectionPosition.max = sections.length + 1;
    const hint = industrySectionPosition.parentElement.querySelector('small');
    if (hint) hint.textContent = `Choose 1–${sections.length + 1}. Existing added sections shift down.`;
    if (industrySectionPositionLabel) industrySectionPositionLabel.textContent = position;
    container.insertBefore(industrySectionPreview, sections[position - 1] || null);
};

industrySectionPosition?.addEventListener('input', placeIndustryInsertionPreview);
industrySectionPosition?.addEventListener('change', placeIndustryInsertionPreview);

const makeIndustrySectionField = (key, field, name, value = '') => {
    const wrapper = document.createElement('div');
    wrapper.className = 'seo-field';
    if (['textarea', 'richtext', 'image'].includes(field.type)) wrapper.classList.add('seo-field-full');

    const label = document.createElement('label');
    label.textContent = field.label || key.replaceAll('_', ' ');
    const fieldId = `industry-add-section-field-${++industrySectionFieldId}`;
    label.htmlFor = fieldId;
    wrapper.appendChild(label);

    let control;
    if (field.type === 'textarea' || field.type === 'richtext') {
        control = document.createElement('textarea');
        control.value = value ?? '';
    } else if (field.type === 'select') {
        control = document.createElement('select');
        Object.entries(field.options || {}).forEach(([optionValue, optionLabel]) => {
            const option = document.createElement('option');
            option.value = optionValue;
            option.textContent = optionLabel;
            option.selected = String(value) === String(optionValue);
            control.appendChild(option);
        });
    } else {
        control = document.createElement('input');
        control.type = field.type === 'image' ? 'file' : 'text';
        if (field.type === 'image') control.accept = 'image/jpeg,image/png,image/webp,image/gif';
        else control.value = value ?? '';
    }

    control.name = name;
    control.id = fieldId;
    wrapper.appendChild(control);
    return wrapper;
};

const renderIndustrySectionFields = (fields, defaults) => {
    industrySectionFields.replaceChildren();

    Object.entries(fields || {}).forEach(([key, field]) => {
        if (field.type !== 'repeater') {
            industrySectionFields.appendChild(makeIndustrySectionField(
                key,
                field,
                `content[${key}]`,
                defaults?.[key] ?? ''
            ));
            return;
        }

        const group = document.createElement('div');
        group.className = 'seo-field seo-field-full seo-add-repeater';
        const groupLabel = document.createElement('label');
        groupLabel.textContent = field.label || key.replaceAll('_', ' ');
        group.appendChild(groupLabel);

        const rows = document.createElement('div');
        rows.className = 'seo-repeater-items';
        const appendRow = (rowData = {}) => {
            const row = document.createElement('div');
            row.className = 'seo-repeater-item';
            const rowIndex = rows.children.length;

            Object.entries(field.fields || {}).forEach(([childKey, childField]) => {
                row.appendChild(makeIndustrySectionField(
                    childKey,
                    childField,
                    `content[${key}][${rowIndex}][${childKey}]`,
                    rowData?.[childKey] ?? ''
                ));
            });

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'seo-add-repeater-remove';
            remove.setAttribute('aria-label', 'Remove item');
            remove.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
            remove.addEventListener('click', () => {
                row.remove();
                Array.from(rows.children).forEach((item, index) => {
                    item.querySelectorAll('[name]').forEach((input) => {
                        input.name = input.name.replace(
                            new RegExp(`(content\\[${key}\\]\\[)\\d+(\\])`),
                            `$1${index}$2`
                        );
                    });
                });
            });
            row.appendChild(remove);
            rows.appendChild(row);
        };

        (Array.isArray(defaults?.[key]) ? defaults[key] : []).forEach(appendRow);
        const add = document.createElement('button');
        add.type = 'button';
        add.className = 'seo-section-preview-button seo-add-repeater-button';
        add.textContent = 'Add item';
        add.addEventListener('click', () => appendRow());
        group.append(rows, add);
        industrySectionFields.appendChild(group);
    });

    industrySectionFields.hidden = false;
};

industrySectionType?.addEventListener('change', async () => {
    const type = industrySectionType.value;
    industryPreviewRequest++;
    industrySectionFields.replaceChildren();
    industrySectionFields.hidden = !type;
    industrySectionFields.textContent = type ? 'Loading section fields…' : '';
    industrySectionPreviewButton.disabled = true;
    industrySectionSubmit.disabled = true;
    industrySectionPreview.hidden = true;
    industrySectionPreviewContent.innerHTML = '<p class="seo-editor-insertion-empty">Fill in the fields, then select Preview layout.</p>';
    if (!type) return;

    try {
        const url = industrySectionPreviewButton.dataset.previewUrl.replace('__template__', encodeURIComponent(type));
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('Section fields could not be loaded.');
        const result = await response.json();
        if (industrySectionType.value !== type) return;

        const values = type === industrySectionOldType && industrySectionOldContent && typeof industrySectionOldContent === 'object'
            ? { ...result.defaults, ...industrySectionOldContent }
            : result.defaults;
        renderIndustrySectionFields(result.fields, values);
        industrySectionPreviewButton.disabled = false;
        industrySectionSubmit.disabled = false;
        industrySectionPreview.hidden = false;
        placeIndustryInsertionPreview();
    } catch (error) {
        if (industrySectionType.value === type) {
            industrySectionFields.textContent = 'Section fields could not be loaded. Please choose the layout again.';
        }
    }
});

industrySectionPreviewButton?.addEventListener('click', async () => {
    const type = industrySectionType.value;
    if (!type) return;

    industrySectionPreview.hidden = false;
    industrySectionPreviewContent.textContent = 'Loading preview…';
    placeIndustryInsertionPreview();
    const requestId = ++industryPreviewRequest;

    try {
        const url = industrySectionPreviewButton.dataset.previewUrl.replace(
            '__template__',
            encodeURIComponent(type)
        );
        const response = await fetch(url, {
            method: 'POST',
            body: new FormData(industryAddSectionForm),
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        if (!response.ok) throw new Error('Section preview could not be loaded.');
        const result = await response.json();
        if (requestId === industryPreviewRequest && industrySectionType.value === type) {
            industrySectionPreviewContent.innerHTML = result.html;
        }
    } catch (error) {
        if (requestId === industryPreviewRequest) {
            industrySectionPreviewContent.textContent = 'Section preview could not be loaded. Please try again.';
        }
    }
});

if (industrySectionType?.value) {
    industrySectionType.dispatchEvent(new Event('change'));
}
</script>
<script src="{{ asset('js/industries.js') }}?v={{ filemtime(public_path('js/industries.js')) }}"></script>
@endpush
