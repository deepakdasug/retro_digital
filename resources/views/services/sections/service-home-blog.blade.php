@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['image'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
@endphp

@if(request()->is('admin/*') || $items->count() >= \App\Support\PageContent::MIN_POSTS)
<section class="home-blog-section section-library" id="articles">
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
            <div class="home-blog-pro-grid">
                @foreach($items as $item)
                    @php
                        $image = \App\Models\Service::resolveImageUrl($item['image'] ?? null);
                        $link = trim((string) ($item['link'] ?? ''));
                    @endphp
                    <article class="home-blog-card-pro {{ $loop->first ? 'is-featured' : 'is-compact' }}">
                        <div class="hbcp-img-wrap">
                            @if($image)
                                <img src="{{ $image }}" alt="{{ $item['title'] ?? '' }}" width="400" height="225" loading="lazy">
                            @else
                                <div class="section-library-media-fallback">
                                    <i class="fa-regular fa-newspaper" aria-hidden="true"></i>
                                </div>
                            @endif
                            @if(filled($item['read_time'] ?? null))
                                <span class="hbcp-read-badge"><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $item['read_time'] }}</span>
                            @endif
                        </div>
                        <div class="hbcp-body">
                            <div class="hbcp-meta-row">
                                @if(filled($item['category'] ?? null))
                                    <span class="hbcp-cat">{{ $item['category'] }}</span>
                                @endif
                                @if(filled($item['date'] ?? null))
                                    <span class="hbcp-date">{{ $item['date'] }}</span>
                                @endif
                            </div>
                            <h3 class="hbcp-title">
                                @if($link !== '')
                                    <a href="{{ $link }}">{{ $item['title'] ?? '' }}</a>
                                @else
                                    {{ $item['title'] ?? '' }}
                                @endif
                            </h3>
                            @if(filled($item['excerpt'] ?? null))
                                <p class="hbcp-excerpt">{{ $item['excerpt'] }}</p>
                            @endif
                            @if($link !== '')
                                <div class="hbcp-footer">
                                    <a href="{{ $link }}" class="hbcp-link">
                                        <span>{{ $item['link_text'] ?? 'Read Article' }}</span>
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
@endif
