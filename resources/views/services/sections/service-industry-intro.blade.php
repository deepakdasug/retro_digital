@php
    $image = \App\Models\Service::resolveImageUrl($data['image'] ?? null);
    $heading = trim((string) ($data['heading'] ?? ''));
    $body = trim((string) ($data['body'] ?? ''));
    $icon = $data['icon'] ?? 'fa-solid fa-layer-group';
    $link = trim((string) ($data['link_url'] ?? ''));
@endphp

<div class="ind-page section-library section-library-industry">
    <section class="ind-u-intro" id="industry-overview">
        <div class="ind-u-container">
            <div class="ind-u-intro-grid">
                <div class="ind-u-intro-copy">
                    <span class="ind-u-kicker">01 // {{ $data['eyebrow'] ?? 'Sector Overview' }}</span>
                    @if($heading !== '')
                        <h2>{{ $heading }}</h2>
                    @endif

                    @if($body !== '')
                        <div class="ind-u-prose">
                            @if(strip_tags($body) !== $body)
                                {!! $body !!}
                            @else
                                @foreach(preg_split('/\R{2,}/', $body) as $paragraph)
                                    <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                                @endforeach
                            @endif
                        </div>
                    @endif

                    @if($link !== '' && filled($data['link_text'] ?? null))
                        <a href="{{ $link }}" class="ind-u-inline-link">
                            <span>{{ $data['link_text'] }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>

                <div class="ind-u-intro-stage">
                    <div class="ind-u-intro-backdrop" aria-hidden="true"></div>
                    <div class="ind-u-intro-card">
                        <div class="ind-u-intro-photo">
                            @if($image)
                                <img src="{{ $image }}" alt="{{ $heading ?: 'Sector overview' }}" loading="lazy">
                            @else
                                <div class="ind-u-intro-placeholder">
                                    <i class="{{ $icon }}" aria-hidden="true"></i>
                                    <strong>{{ $data['note_title'] ?? 'Sector overview' }}</strong>
                                </div>
                            @endif
                        </div>

                        @if(filled($data['note_title'] ?? null) || filled($data['note_text'] ?? null))
                            <div class="ind-u-intro-bar">
                                <span class="ind-u-intro-bar-icon" aria-hidden="true">
                                    <i class="{{ $icon }}"></i>
                                </span>
                                <div>
                                    @if(filled($data['note_title'] ?? null))
                                        <strong>{{ $data['note_title'] }}</strong>
                                    @endif
                                    @if(filled($data['note_text'] ?? null))
                                        <p>{{ $data['note_text'] }}</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
