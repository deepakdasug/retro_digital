@php
    $items = collect($data['items'] ?? [])
        ->filter(fn ($item) => is_array($item) && (filled($item['dimension'] ?? null) || filled($item['retro_status'] ?? null) || filled($item['typical_status'] ?? null)))
        ->values();
    $heading = trim((string) ($data['heading'] ?? ''));
    $accent = trim((string) ($data['accent'] ?? ''));
@endphp

<section class="rvs-section section-library section-library-comparison" id="comparison">
    <div class="bento-container">
        @if($heading !== '' || $accent !== '' || filled($data['subheading'] ?? null) || filled($data['eyebrow'] ?? null))
            <div class="rvs-section-header">
                @if(filled($data['eyebrow'] ?? null))
                    <span class="rvs-badge"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> {{ $data['eyebrow'] }}</span>
                @endif
                @if($heading !== '' || $accent !== '')
                    <h2 class="rvs-section-heading">
                        {{ $heading }}@if($accent !== '') <span class="bento-heading-gradient">{{ $accent }}</span>@endif
                    </h2>
                @endif
                @if(filled($data['subheading'] ?? null))
                    <p class="rvs-section-subtitle">{{ $data['subheading'] }}</p>
                @endif
            </div>
        @endif

        @if($items->isNotEmpty())
            <div class="retrotech-vs-agency-card">
                <div class="rvs-table-wrap">
                    <table class="rvs-table">
                        <thead>
                            <tr>
                                <th class="rvs-col-dim"><span class="rvs-th-lbl">Delivery Dimension</span></th>
                                <th class="rvs-col-retro">
                                    <div class="rvs-th-hero">
                                        <div class="rvs-th-hero-top">
                                            <span class="rvs-brand-title"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> {{ $data['retro_title'] ?? 'Retrotech Digital' }}</span>
                                            @if(filled($data['retro_badge'] ?? null))
                                                <span class="rvs-badge-highlight">{{ $data['retro_badge'] }}</span>
                                            @endif
                                        </div>
                                        <span class="rvs-brand-sub">{{ $data['retro_subtitle'] ?? 'Senior-Led Agile Engineering' }}</span>
                                    </div>
                                </th>
                                <th class="rvs-col-typical">
                                    <div class="rvs-th-muted">
                                        <span class="rvs-muted-title"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> {{ $data['typical_title'] ?? 'Typical IT Agencies' }}</span>
                                        <span class="rvs-muted-sub">{{ $data['typical_subtitle'] ?? 'Traditional Outsourcing Model' }}</span>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $item)
                                <tr>
                                    <td class="rvs-cell-dim">
                                        <div class="rvs-dim-wrap">
                                            <div class="rvs-dim-icon"><i class="{{ $item['icon'] ?? 'fa-solid fa-circle-dot' }}" aria-hidden="true"></i></div>
                                            <div class="rvs-dim-text">
                                                <strong>{{ $item['dimension'] ?? '' }}</strong>
                                                @if(filled($item['dimension_desc'] ?? null))
                                                    <span class="rvs-dim-desc">{{ $item['dimension_desc'] }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="rvs-cell-retro">
                                        <div class="rvs-cell-inner">
                                            <span class="rvs-status rvs-yes">
                                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                                <span>{{ $item['retro_status'] ?? '' }}</span>
                                            </span>
                                            @if(filled($item['retro_detail'] ?? null))
                                                <small>{{ $item['retro_detail'] }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="rvs-cell-typical">
                                        <div class="rvs-cell-inner">
                                            <span class="rvs-status rvs-no">
                                                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                                <span>{{ $item['typical_status'] ?? '' }}</span>
                                            </span>
                                            @if(filled($item['typical_detail'] ?? null))
                                                <small>{{ $item['typical_detail'] }}</small>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</section>
