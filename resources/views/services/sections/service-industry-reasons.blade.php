@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['description'] ?? null)))
        ->values();
@endphp

<div class="ind-page section-library section-library-industry">
    <section class="ind-u-reasons" id="industry-solutions">
        <div class="ind-u-reasons-glow" aria-hidden="true"></div>
        <div class="ind-u-container">
            <div class="ind-u-reasons-layout">
                <div class="ind-u-reasons-aside">
                    <span class="ind-u-kicker ind-u-kicker--light">03 // {{ $data['eyebrow'] ?? 'Why Retrotech Digital' }}</span>
                    @if(filled($data['heading'] ?? null))
                        <h2>{{ $data['heading'] }}</h2>
                    @endif
                    @if(filled($data['description'] ?? null))
                        <p>{{ $data['description'] }}</p>
                    @endif
                    <div class="ind-u-reasons-meter" aria-hidden="true"><span></span></div>
                </div>

                <div class="ind-u-reasons-stagger">
                    @foreach($items as $item)
                        <article class="ind-u-reason-block {{ $loop->index % 2 === 1 ? 'is-offset' : '' }}">
                            <div class="ind-u-reason-head">
                                <span class="ind-u-reason-num">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                <span class="ind-u-reason-line" aria-hidden="true"></span>
                            </div>
                            <h3>{{ $item['title'] ?? '' }}</h3>
                            @if(filled($item['description'] ?? null))
                                <p>{{ $item['description'] }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</div>
