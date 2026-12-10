@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['image'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
@endphp

<section class="home-pillars-section section-library" id="pillars">
    <div class="bento-container">
        @if($heading !== '' || $accent !== '' || filled($data['subheading'] ?? null) || filled($data['eyebrow'] ?? null))
            <header class="bento-header section-library-head">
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
            </header>
        @endif

        @if($items->isNotEmpty())
            <div class="about-pillars-mosaic section-library-mosaic">
                @foreach($items as $item)
                    @php
                        $image = \App\Models\Service::resolveImageUrl($item['image'] ?? null);
                        $icon = $item['icon'] ?? 'fa-solid fa-cubes';
                    @endphp
                    <div class="pillar-tile-item is-revealed">
                        @if($image)
                            <div class="pti-thumb-wrap">
                                <img src="{{ $image }}" alt="{{ $item['title'] ?? '' }}" loading="lazy" decoding="async">
                                <span class="pti-number">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            </div>
                        @endif
                        <div class="pti-content">
                            <div class="pti-header">
                                <span class="pti-icon"><i class="{{ $icon }}" aria-hidden="true"></i></span>
                                <h3 class="pti-title">{{ $item['title'] ?? '' }}</h3>
                            </div>
                            @if(filled($item['description'] ?? null))
                                <p class="pti-desc">{{ $item['description'] }}</p>
                            @endif
                            @if(filled($item['kpi'] ?? null))
                                <div class="pti-kpi"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ $item['kpi'] }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
