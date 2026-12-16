@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['question'] ?? null) || filled($item['answer'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
    $trustPoints = collect(preg_split('/\R/', (string) ($data['help_trust'] ?? '')))->map(fn ($line) => trim($line))->filter()->values();
    $primaryLink = trim((string) ($data['help_button_link'] ?? ''));
    $secondaryLink = trim((string) ($data['help_secondary_link'] ?? ''));
@endphp

@if(request()->is('admin/*') || $items->isNotEmpty())
<section class="faq-section-home section-library section-library-faq" id="faqs">
    <div class="bento-container">
        <div class="faq-split-layout">
            <div class="faq-help-desk">
                @if(filled($data['eyebrow'] ?? null))
                    <span class="bento-kicker-badge"><span class="bkb-ping"><span class="bkb-ping-dot"></span></span>{{ $data['eyebrow'] }}</span>
                @endif
                @if($heading !== '' || $accent !== '')
                    <h2 class="faq-main-title">
                        {{ $heading }}@if($accent !== '') <span class="bento-heading-gradient">{{ $accent }}</span>@endif
                    </h2>
                @endif
                @if(filled($data['subheading'] ?? null))
                    <p class="faq-main-subtitle">{{ $data['subheading'] }}</p>
                @endif

                <div class="faq-help-card">
                    <div class="fhc-header">
                        <div class="fhc-avatar-pulse">
                            <i class="fa-solid fa-headset" aria-hidden="true"></i>
                            <span class="fhc-online-dot"></span>
                        </div>
                        <div class="fhc-meta">
                            <h4 class="fhc-title">{{ $data['help_title'] ?? 'Have a specific question?' }}</h4>
                            @if(filled($data['help_subtitle'] ?? null))
                                <p class="fhc-sub">{{ $data['help_subtitle'] }}</p>
                            @endif
                        </div>
                    </div>
                    @if(filled($data['help_description'] ?? null))
                        <p class="fhc-desc">{{ $data['help_description'] }}</p>
                    @endif
                    <div class="fhc-actions">
                        @if($primaryLink !== '' && filled($data['help_button_text'] ?? null))
                            <a href="{{ $primaryLink }}" class="fhc-wa-btn">
                                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> {{ $data['help_button_text'] }}
                            </a>
                        @endif
                        @if($secondaryLink !== '' && filled($data['help_secondary_text'] ?? null))
                            <a href="{{ $secondaryLink }}" class="fhc-link-btn contact-page-link">
                                {{ $data['help_secondary_text'] }} →
                            </a>
                        @endif
                    </div>
                    @if($trustPoints->isNotEmpty())
                        <div class="fhc-trust-list">
                            @foreach($trustPoints as $point)
                                <span><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ $point }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            @if($items->isNotEmpty())
                <div class="faq-accordion-group">
                    @foreach($items as $item)
                        <details class="faq-acc-item" name="section-faqs">
                            <summary class="faq-acc-summary">
                                <div class="faq-acc-meta">
                                    @if(filled($item['category'] ?? null))
                                        <span class="faq-category-tag">{{ $item['category'] }}</span>
                                    @endif
                                    <h3 class="faq-acc-q">{{ $item['question'] ?? '' }}</h3>
                                </div>
                                <span class="faq-acc-icon" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
                            </summary>
                            <div class="faq-acc-content">
                                <p>{!! nl2br(e($item['answer'] ?? '')) !!}</p>
                            </div>
                        </details>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
@endif
