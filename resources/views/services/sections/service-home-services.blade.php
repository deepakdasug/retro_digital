@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['description'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
@endphp

<section class="home-services-section section-library" id="solutions">
    <div class="services-ambient-glow services-ambient-glow-1" aria-hidden="true"></div>
    <div class="services-ambient-glow services-ambient-glow-2" aria-hidden="true"></div>

    <div class="services-container">
        @if($heading !== '' || $accent !== '' || filled($data['subheading'] ?? null) || filled($data['eyebrow'] ?? null))
            <header class="services-header">
                @if(filled($data['eyebrow'] ?? null))
                    <span class="services-kicker"><span class="sk-ping"><span class="sk-ping-dot"></span></span>{{ $data['eyebrow'] }}</span>
                @endif
                @if($heading !== '' || $accent !== '')
                    <h2 class="services-heading">
                        {{ $heading }}@if($accent !== '') <span class="services-heading-accent">{{ $accent }}</span>@endif
                    </h2>
                @endif
                @if(filled($data['subheading'] ?? null))
                    <p class="services-subtitle">{{ $data['subheading'] }}</p>
                @endif
            </header>
        @endif

        @if($items->isNotEmpty())
            <div class="services-showcase-grid">
                @foreach($items as $item)
                    @php
                        $image = \App\Models\Service::resolveImageUrl($item['image'] ?? null);
                        $icon = $item['icon'] ?? 'fa-solid fa-code';
                        $tags = collect(explode(',', (string) ($item['tags'] ?? '')))->map(fn ($tag) => trim($tag))->filter()->values();
                        $link = trim((string) ($item['link'] ?? ''));
                    @endphp
                    <article class="service-card">
                        <div class="sc-media">
                            @if($image)
                                <img src="{{ $image }}" alt="{{ $item['title'] ?? '' }}" loading="lazy" decoding="async">
                            @endif
                            <div class="sc-media-overlay"></div>
                            @if(filled($item['badge'] ?? null))
                                <span class="sc-floating-badge"><i class="{{ $icon }}" aria-hidden="true"></i> {{ $item['badge'] }}</span>
                            @endif
                        </div>
                        <div class="sc-content">
                            <h3 class="sc-title">
                                @if($link !== '')
                                    <a href="{{ $link }}">{{ $item['title'] ?? '' }}</a>
                                @else
                                    {{ $item['title'] ?? '' }}
                                @endif
                            </h3>
                            @if(filled($item['description'] ?? null))
                                <p class="sc-desc">{{ $item['description'] }}</p>
                            @endif
                            @if($tags->isNotEmpty())
                                <div class="sc-tags">
                                    @foreach($tags as $tag)
                                        <span class="sc-tag">{{ $tag }}</span>
                                    @endforeach
                                </div>
                            @endif
                            @if($link !== '' && filled($item['link_text'] ?? null))
                                <div class="sc-footer">
                                    <a href="{{ $link }}" class="sc-action-btn">
                                        <span>{{ $item['link_text'] }}</span>
                                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                    </a>
                                </div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>
