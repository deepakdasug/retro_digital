@extends('services.layouts.service-editor-layout')

@section('title', $service->title . ' Visual Editor')

@section('content')
<style>
    .service-save-notice.service-editor-content {
        margin: 16px auto 8px;
        background: #e7f7ec;
        border: 1px solid #27623c;
        color: #14532d;
        padding: 1rem 1.5rem;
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
</style>
<header class="service-editor-topbar">
    <a class="service-editor-brand" href="{{ route('admin.dashboard', ['tab' => 'overview']) }}" aria-label="Retrotech Digital admin dashboard">
        <img src="{{ asset('assets/images/retrotech-mark.png') }}" alt="">
        <span>Retrotech Digital · Admin</span>
    </a>
    <div class="service-editor-actions">
        @include('partials.theme-controls')
        <a href="{{ route('admin.webpages.edit', $service) }}">Page settings</a>
        <a href="{{ route('webpages.show', ['section' => $service->page_section, 'slug' => $service->slug]) }}" target="_blank" rel="noopener">View live page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
    </div>
</header>

<main class="service-editor-main">
    <div class="service-editor-intro">
        <div class="service-editor-intro-heading">
            <div>
                <span class="service-eyebrow">Page 2 of 2 · {{ $sectionLabels[$service->page_section] ?? 'Webpage' }} visual editor</span>
                <h1>{{ $service->title }}</h1>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
                <button id="toggle-all-sections" type="button" class="service-toggle-all-btn"><i class="fa-solid fa-compress" aria-hidden="true"></i> <span>Collapse all</span></button>
                <span class="service-editor-section-count"><i class="fa-solid fa-layer-group" aria-hidden="true"></i> {{ $service->sections->count() }} sections</span>
            </div>
        </div>
        <p>Edit the page sections below, change their order, or add another reusable layout.</p>
        <div class="service-editor-url"><span>Page URL</span><code>/{{ $service->page_section }}/{{ $service->slug }}</code></div>
        @if($service->page_section === 'services')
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
                        data-src="{{ route('webpages.show', ['section' => $service->page_section, 'slug' => $service->slug]) }}"
                        title="Saved {{ $service->title }} page" loading="lazy"></iframe>
                </div>
            </dialog>
        @endif
    </div>
    @if($errors->any())<div class="service-editor-flash service-editor-content" style="border-color:#e5b9b9;background:#fff3f3;color:#8f2727">Some section values need attention. Review the fields and save again.</div>@endif
    <form id="save-page-form" action="{{ route('admin.webpages.save', $service) }}" method="POST" enctype="multipart/form-data" novalidate>
        @csrf
        @if(session('success'))
            <div class="service-save-notice service-editor-content" role="status" aria-live="polite">
                <p>{{ session('success') }}</p>
                <nav class="service-save-notice-actions">
                    <a href="{{ route('admin.dashboard', ['tab' => 'webpage']) }}">Go to admin dashboard</a>
                    <a href="{{ route('admin.webpages.editor', $service) }}" style="background:#fff;color:#2f6f46;">Back to visual editor</a>
                    <a href="{{ route('webpages.show', ['section' => $service->page_section, 'slug' => $service->slug]) }}" target="_blank" rel="noopener">View page <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
                </nav>
            </div>
        @endif
        <div class="service-editor-content service-save-page-form">
            <span class="service-save-page-copy"><strong>Page changes</strong><small>Edits, section order, and removals stay as drafts until saved.</small></span>
            <span data-save-status role="status" aria-live="polite"></span>
            <button class="service-editor-save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Save page</button>
        </div>



    <div class="service-editor-stage">
        <div class="seo-service-page">
            @forelse($service->sections as $index => $section)
                @php
                    $template = $templates[$section->section_type] ?? null;
                    $data = is_array($section->content) ? $section->content : [];
                @endphp
                @continue(!$template)
                <section class="service-editor-section {{ $section->is_active ? '' : 'is-hidden' }} {{ session('page_saved') ? 'is-collapsed' : '' }}" id="section-{{ $section->id }}">
                    <div class="service-editor-section-bar">
                        <span><i class="fa-solid fa-grip-lines" aria-hidden="true"></i> <span data-section-position>Section {{ $index + 1 }}</span> · {{ $template['name'] }}{{ $section->is_active ? '' : ' · Hidden from visitors' }} <em data-pending-label hidden>· Marked for removal; not live until saved</em></span>
                        <div class="service-editor-section-actions">
                            <button class="service-editor-collapse" type="button" data-toggle-section aria-expanded="{{ session('page_saved') ? 'false' : 'true' }}" aria-controls="section-content-{{ $section->id }}"><i class="fa-solid fa-chevron-up" aria-hidden="true"></i> <span>{{ session('page_saved') ? 'Expand' : 'Collapse' }}</span></button>
                            <button class="service-editor-remove" type="button" data-remove-section="{{ $section->id }}" aria-pressed="false"><i class="fa-regular fa-trash-can" aria-hidden="true"></i> Remove</button>
                        </div>
                    </div>

                    <div class="service-editor-section-content" id="section-content-{{ $section->id }}">
                    <div class="service-editor-preview">
                        @include('services.sections.service-section', ['data' => $data, 'section' => $section])
                    </div>

                    <details class="service-editor-edit">
                        <summary><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i> Edit this section</summary>
                            <div class="service-editor-fields">
                                @include('admin.partials.reusable-section-fields', [
                                    'section' => $section,
                                    'template' => $template,
                                    'data' => $data,
                                    'position' => $index + 1,
                                    'totalSections' => $service->sections->count(),
                                ])
                            </div>
                    </details>
                    </div>
                </section>
            @empty
                <div class="service-editor-content" data-no-sections><p>No sections yet. Add one below to build the page.</p></div>
            @endforelse
            <section class="service-editor-section service-editor-insertion-preview" data-insertion-preview hidden>
                <div class="service-editor-section-bar">
                    <span><i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i> New section preview · Position <strong data-insertion-position></strong></span>
                </div>
                <div class="service-editor-preview" data-insertion-content>
                    <p class="service-editor-insertion-empty">Choose a layout, then select Preview layout to see it here.</p>
                </div>
            </section>
        </div>
    </div>
    </form>

    @include('admin.partials.add-section-card', [
        'storeUrl' => route('admin.webpages.sections.store', $service),
        'previewUrl' => route('admin.webpages.sections.preview', ['service' => $service, 'type' => '__template__']),
        'templates' => $templates,
        'templateContext' => 'services',
        'newSectionPosition' => $service->sections->count() + 1,
    ])
</main>
@endsection

@push('scripts')
@include('admin.partials.reusable-section-editor-scripts', [
    'stageContainerSelector' => '.service-editor-stage .seo-service-page',
    'uploadMediaUrl' => route('admin.webpages.upload_media'),
    'hasExistingFaq' => (bool) $service->sections->contains(fn($s) => in_array($s->section_type, ['faq', 'seo_faq'])),
])
<script>
document.addEventListener('DOMContentLoaded', () => {
    const notice = document.querySelector('.service-save-notice');
    if (notice) {
        setTimeout(() => {
            notice.style.opacity = '0';
            notice.style.transition = 'opacity 0.5s ease';
            setTimeout(() => { notice.remove(); }, 500);
        }, 3000);
    }
});
</script>
@endpush
