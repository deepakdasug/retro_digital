@php
    $image = \App\Models\Service::resolveImageUrl($data['image'] ?? null);
    $icon = $data['icon'] ?? 'fa-solid fa-layer-group';
    $title = trim((string) ($data['title'] ?? ''));
    $eyebrow = trim((string) ($data['eyebrow'] ?? ''));
    $primaryLink = trim((string) ($data['primary_link'] ?? ''));
    $secondaryLink = trim((string) ($data['secondary_link'] ?? ''));
    $facts = collect($data['facts'] ?? [])
        ->filter(fn ($fact) => is_array($fact) && (filled($fact['label'] ?? null) || filled($fact['value'] ?? null)))
        ->values();
    $eyebrowLabel = $eyebrow !== '' ? $eyebrow : 'Industry Solutions';
    $titleLabel = $title !== '' ? $title : 'Engineering for your sector';
@endphp

<div class="ind-page section-library section-library-industry">
    <section class="ind-u-hero">
        <div class="ind-u-hero-glow" aria-hidden="true"></div>
        <div class="ind-u-hero-grid" aria-hidden="true"></div>

        <div class="ind-u-container">
            <div class="ind-u-hero-top">
                <nav class="ind-u-crumb" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}">Home</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('industries.index') }}">Industries</a>
                    <span aria-hidden="true">/</span>
                    <strong>{{ $titleLabel }}</strong>
                </nav>

                <span class="ind-u-pill">
                    <i class="ind-u-dot" aria-hidden="true"></i>
                    {{ $eyebrowLabel }}
                </span>
            </div>

            <div class="ind-u-hero-grid-main">
                <div class="ind-u-hero-stage">
                    <div class="ind-u-hero-media">
                        @if($image)
                            <img src="{{ $image }}" alt="{{ $titleLabel }}" loading="eager" fetchpriority="high" decoding="async">
                        @else
                            <div class="ind-u-hero-fallback">
                                <i class="{{ $icon }}" aria-hidden="true"></i>
                                <span>{{ $titleLabel }}</span>
                            </div>
                        @endif
                        <div class="ind-u-hero-scrim" aria-hidden="true"></div>
                    </div>

                    <div class="ind-u-hero-frame-tag">
                        <span class="ind-u-hero-frame-icon" aria-hidden="true">
                            <i class="{{ $icon }}"></i>
                        </span>
                        <div>
                            <small>{{ $data['tag_label'] ?? 'SECTOR PRACTICE' }}</small>
                            <strong>{{ $data['tag_title'] ?? 'Full-Stack Industry Architecture' }}</strong>
                        </div>
                    </div>
                </div>

                <div class="ind-u-hero-command">
                    <span class="ind-u-kicker ind-u-kicker--light">{{ $eyebrowLabel }}</span>
                    <h1 class="ind-u-h1">{{ $titleLabel }}</h1>

                    @if(filled($data['description'] ?? null))
                        <p class="ind-u-hero-desc">{{ $data['description'] }}</p>
                    @endif

                    <div class="ind-u-hero-actions">
                        <a href="{{ $primaryLink !== '' ? $primaryLink : '#contact' }}" class="ind-u-btn ind-u-btn--primary">
                            <span>{{ $data['primary_text'] ?? 'Book a Consultation' }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>

                        @if(filled($data['secondary_text'] ?? null) || $secondaryLink !== '')
                            <a href="{{ $secondaryLink !== '' ? $secondaryLink : '#contact' }}" class="ind-u-btn ind-u-btn--outline">
                                <span>{{ $data['secondary_text'] ?? 'Explore Capabilities' }}</span>
                                <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>

                    @if($facts->isNotEmpty())
                        <dl class="ind-u-hero-facts">
                            @foreach($facts as $fact)
                                <div>
                                    <dt>{{ $fact['label'] ?? '' }}</dt>
                                    <dd>{{ $fact['value'] ?? '' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>
            </div>

            <div class="ind-u-hero-footer">
                <span class="ind-u-mono">{{ $data['index_label'] ?? 'RETROTECH DIGITAL · INDUSTRY PRACTICE' }}</span>
            </div>
        </div>
    </section>
</div>
