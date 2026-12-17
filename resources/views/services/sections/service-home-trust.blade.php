@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['description'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
@endphp

<section class="why-choose-section section-library section-library-trust" id="trust">
    <div class="bento-container">
        @if($heading !== '' || $accent !== '' || filled($data['subheading'] ?? null) || filled($data['eyebrow'] ?? null))
            <div class="bento-header">
                @if(filled($data['eyebrow'] ?? null))
                    <span class="bento-kicker-badge"><span class="bkb-ping"><span class="bkb-ping-dot"></span></span>{{ $data['eyebrow'] }}</span>
                @endif
                @if($heading !== '' || $accent !== '')
                    <h2 class="bento-heading">
                        {{ $heading }}@if($accent !== '') <span class="bento-heading-gradient">{{ $accent }}</span>@endif
                    </h2>
                @endif
                @if(filled($data['subheading'] ?? null))
                    <p class="bento-subtitle">{{ $data['subheading'] }}</p>
                @endif
            </div>
        @endif

        @if($items->isNotEmpty())
            <div class="why-cards-stage">
                @foreach($items as $item)
                    @php
                        $image = \App\Models\Service::resolveImageUrl($item['image'] ?? null);
                        $icon = $item['icon'] ?? 'fa-solid fa-award';
                        $lines = collect(preg_split('/\R/', (string) ($item['deliverables'] ?? '')))->map(fn ($line) => trim($line))->filter()->values();
                        $link = trim((string) ($item['link'] ?? ''));
                    @endphp
                    <div class="why-stack-card {{ strcasecmp(trim((string) ($item['title'] ?? '')), 'Senior Tech Talent') === 0 ? 'why-stack-card-round' : '' }}" data-index="{{ $loop->index }}">
                        <div class="wsc-grid">
                            <div class="wsc-content">
                                @if(filled($item['kicker'] ?? null))
                                    <div class="wsc-kicker">
                                        <span class="wsc-kicker-tag"><i class="{{ $icon }}" aria-hidden="true"></i> {{ $item['kicker'] }}</span>
                                    </div>
                                @endif
                                <h3 class="wsc-title">
                                    {{ $item['title'] ?? '' }}@if(filled($item['accent'] ?? null)) <span class="wsc-title-accent">{{ $item['accent'] }}</span>@endif
                                </h3>

                                @if($lines->isNotEmpty())
                                    <div class="wsc-deliverables-grid">
                                        @foreach($lines as $line)
                                            @php
                                                $parts = preg_split('/\s+[—–-]\s+/u', $line, 2);
                                                $lead = $parts[0] ?? $line;
                                                $detail = $parts[1] ?? null;
                                            @endphp
                                            <div class="wsc-deliv-item">
                                                <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                                                <span><strong>{{ $lead }}</strong>@if($detail) — {{ $detail }}@endif</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                @if($link !== '' || filled($item['badge'] ?? null))
                                    <div class="wsc-footer-bar">
                                        @if($link !== '')
                                            <a href="{{ $link }}" class="wsc-action-link contact-page-link">
                                                <span>{{ $item['link_text'] ?? 'Learn more' }}</span>
                                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        @if(filled($item['badge'] ?? null))
                                            <span class="wsc-badge-trust">
                                                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ $item['badge'] }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="wsc-media">
                                <div class="wsc-img-backdrop">
                                    @if($image)
                                        <img class="wsc-bleed-img" src="{{ $image }}" alt="{{ $item['title'] ?? '' }}" loading="lazy" decoding="async">
                                    @else
                                        <div class="section-library-media-fallback">
                                            <i class="{{ $icon }}" aria-hidden="true"></i>
                                        </div>
                                    @endif
                                    @if(filled($item['pill_top'] ?? null))
                                        <div class="wsc-floating-pill wsc-pill-top">
                                            <span class="wsc-fp-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                                            <span>{{ $item['pill_top'] }}</span>
                                        </div>
                                    @endif
                                    @if(filled($item['pill_bottom'] ?? null))
                                        <div class="wsc-floating-pill wsc-pill-bottom">
                                            <span class="wsc-fp-icon"><i class="fa-solid fa-certificate" aria-hidden="true"></i></span>
                                            <span>{{ $item['pill_bottom'] }}</span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
