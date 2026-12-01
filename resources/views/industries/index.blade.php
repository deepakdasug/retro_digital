@extends('layouts.app')

@section('title', 'Industries We Serve | Sector Software & Growth Solutions - Retrotech Digital')
@section('description', 'Explore Retrotech Digital solutions across 12 industry verticals: Ecommerce, Real Estate, Manufacturing, Healthcare, Finance, EdTech, Logistics, Travel, Media, Beauty, Oil & Gas, and bespoke sectors.')
@section('keywords', 'industries software solutions, ecommerce development, real estate CRM, manufacturing ERPNext, healthcare patient portals, fintech onboarding, Retrotech Digital')
@section('canonical', route('industries.index'))
@section('og_image', asset('assets/images/enterprise.webp'))

@push('head')
@php
    $industriesSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        '@id' => route('industries.index') . '#industries-collection',
        'name' => 'Industries We Serve — Retrotech Digital',
        'description' => 'Sector-tailored software engineering, automation, and digital growth ecosystems across 12 industries.',
        'url' => route('industries.index'),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => count($industries),
            'itemListElement' => collect($industries)->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['name'],
                'url' => $item['url'],
            ])->all(),
        ],
    ];
@endphp
<script type="application/ld+json">@json($industriesSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/industries-overview.css') }}?v={{ filemtime(public_path('css/industries-overview.css')) }}">
@endpush

@section('content')
<main class="ind-overview" id="industriesOverviewMain">

  {{-- =========================================================================
       1. LIGHT EDITORIAL SECTOR BANNER
       ========================================================================= --}}
  <section class="io-banner" aria-labelledby="industries-page-heading">
    <div class="io-container">
      <div class="io-banner-top">
        <nav class="io-breadcrumb" aria-label="Breadcrumb">
          <a href="{{ route('home') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
          <span aria-hidden="true">/</span>
          <span class="io-current">Who We Serve</span>
        </nav>

        <span class="io-banner-tag">{{ count($industries) }} Industry Blueprints &bull; 3 Domain Clusters</span>
      </div>

      <div class="io-banner-grid">
        <div>
          <span class="io-kicker">Domain Expertise</span>
          <h1 class="io-banner-title" id="industries-page-heading">
            Sector-Native Software &amp; Growth <span>Engineered for Reality.</span>
          </h1>
          <p class="io-banner-lead">
            Every industry carries distinct compliance rules, buyer journeys, and operational bottlenecks. Explore how Retrotech Digital adapts web platforms, ERP/CRM integrations, WhatsApp automation, and search growth across twelve specialized sectors.
          </p>
          <div class="io-banner-actions">
            <a href="#sector-spotlight" class="io-btn-mint">
              <span>Inspect Sector Blueprints</span>
              <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
            </a>
            <a href="#contact" class="io-btn-ghost">
              <span>Discuss Your Industry Stack</span>
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
        </div>

        <div class="io-stat-ledger" aria-label="Cross-industry benchmarks">
          <div class="io-stat-row">
            <span class="io-stat-val">{{ count($industries) }}</span>
            <span class="io-stat-lbl">Dedicated Sector Blueprints</span>
          </div>
          <div class="io-stat-row">
            <span class="io-stat-val">350+</span>
            <span class="io-stat-lbl">Production Rollouts Worldwide</span>
          </div>
          <div class="io-stat-row">
            <span class="io-stat-val">100%</span>
            <span class="io-stat-lbl">Source IP &amp; Data Ownership</span>
          </div>
          <div class="io-stat-row">
            <span class="io-stat-val">99.98%</span>
            <span class="io-stat-lbl">Monitored Production Uptime</span>
          </div>
        </div>
      </div>

      <div class="io-cluster-strip" aria-label="Jump to industry cluster">
        @foreach($clusters as $cluster)
          <a href="#cluster-{{ $cluster['key'] }}" class="io-cluster-jump">
            <span>
              <small>{{ $cluster['code'] }} &bull; {{ count($cluster['items']) }} SECTORS</small>
              <strong>{{ $cluster['title'] }}</strong>
            </span>
            <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
          </a>
        @endforeach
      </div>
    </div>
  </section>

  {{-- =========================================================================
       2. MASTER-DETAIL SECTOR SPOTLIGHT STAGE
       ========================================================================= --}}
  <section class="io-stage-section" id="sector-spotlight" aria-labelledby="spotlight-heading">
    <div class="io-container">
      <div class="io-section-head">
        <div>
          <span class="io-eyebrow">Interactive Preview</span>
          <h2 class="io-section-title" id="spotlight-heading">Compare Sector Solutions Side by Side</h2>
        </div>
        <p class="io-section-sub">
          Select any vertical below to preview its core workflows, integration focus, and open the full industry blueprint.
        </p>
      </div>

      <div class="io-stage-shell">
        <div class="io-selector-list" role="tablist" aria-label="Select an industry to preview" data-lenis-prevent-wheel="true">
          @foreach($industries as $idx => $item)
            <button
              type="button"
              class="io-selector-btn {{ $idx === 0 ? 'is-active' : '' }}"
              role="tab"
              id="sector-tab-{{ $item['slug'] }}"
              aria-controls="sector-panel-{{ $item['slug'] }}"
              aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
              data-sector-tab="{{ $item['slug'] }}">
              <span class="io-selector-left">
                <i class="{{ $item['icon'] }}" aria-hidden="true"></i>
                <span class="io-selector-name">{{ $item['name'] }}</span>
              </span>
              <span class="io-selector-num">{{ $item['number'] }}</span>
            </button>
          @endforeach
        </div>

        <div class="io-dossier-stage">
          @foreach($industries as $idx => $item)
            <article
              class="io-dossier-panel"
              id="sector-panel-{{ $item['slug'] }}"
              role="tabpanel"
              aria-labelledby="sector-tab-{{ $item['slug'] }}"
              data-sector-panel="{{ $item['slug'] }}"
              @if($idx !== 0) hidden @endif>
              <div class="io-dossier-top">
                <div>
                  <span class="io-dossier-meta">{{ $item['number'] }} &bull; {{ $item['cluster_label'] }}</span>
                  <h3 class="io-dossier-title">{{ $item['headline'] }}</h3>
                  <p class="io-dossier-desc">{{ $item['short_description'] }}</p>
                </div>

                <div class="io-dossier-media">
                  <img src="{{ $item['image'] }}" alt="{{ $item['name'] }} technology solutions" loading="lazy" decoding="async">
                </div>
              </div>

              @if(!empty($item['highlights']))
                <div class="io-dossier-highlights">
                  @foreach($item['highlights'] as $feature)
                    <div class="io-highlight-box">
                      <i class="{{ $feature['icon'] }}" aria-hidden="true"></i>
                      <h4>{{ $feature['title'] }}</h4>
                      <p>{{ $feature['description'] }}</p>
                    </div>
                  @endforeach
                </div>
              @endif

              <div class="io-dossier-footer">
                <a href="{{ $item['url'] }}" class="io-btn-primary">
                  <span>Open Full {{ $item['name'] }} Blueprint</span>
                  <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
                <a href="#contact" class="io-dossier-secondary-link">
                  <span>Request {{ $item['name'] }} Proposal</span>
                  <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                </a>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </div>
  </section>

  {{-- =========================================================================
       3. 3-COLUMN EDITORIAL CLUSTER BROADSHEET
       ========================================================================= --}}
  <section class="io-clusters-section" id="industry-clusters" aria-labelledby="clusters-heading">
    <div class="io-container">
      <div class="io-section-head">
        <div>
          <span class="io-eyebrow">Complete Directory</span>
          <h2 class="io-section-title" id="clusters-heading">Industries Organized by Operating Model</h2>
        </div>
        <p class="io-section-sub">
          Jump straight to any industry dossier to review sector capabilities, FAQs, and security architecture.
        </p>
      </div>

      <div class="io-clusters-board">
        @foreach($clusters as $cluster)
          <section class="io-cluster-col" id="cluster-{{ $cluster['key'] }}" aria-labelledby="cluster-head-{{ $cluster['key'] }}">
            <header class="io-cluster-col-head">
              <span class="io-cluster-code">{{ $cluster['code'] }}</span>
              <h3 id="cluster-head-{{ $cluster['key'] }}">{{ $cluster['title'] }}</h3>
              <p>{{ $cluster['summary'] }}</p>
            </header>

            <div class="io-cluster-list">
              @foreach($cluster['items'] as $sector)
                <a href="{{ $sector['url'] }}" class="io-cluster-row">
                  <div class="io-cluster-row-main">
                    <span class="io-cluster-icon" aria-hidden="true"><i class="{{ $sector['icon'] }}"></i></span>
                    <div>
                      <h4>{{ $sector['name'] }}</h4>
                      <p>{{ $sector['short_description'] }}</p>
                    </div>
                  </div>
                  <i class="fa-solid fa-arrow-right io-cluster-arrow" aria-hidden="true"></i>
                </a>
              @endforeach
            </div>
          </section>
        @endforeach
      </div>
    </div>
  </section>

  {{-- =========================================================================
       4. CROSS-SECTOR 4-LAYER ARCHITECTURE MATRIX
       ========================================================================= --}}
  <section class="io-layers-section" aria-labelledby="layers-heading">
    <div class="io-container">
      <div class="io-section-head">
        <div>
          <span class="io-eyebrow">Shared Foundations</span>
          <h2 class="io-section-title" id="layers-heading">How Core Engineering &amp; Growth Layers Map Across Sectors</h2>
        </div>
        <p class="io-section-sub">
          Every sector blueprint combines modular technology and acquisition layers backed by our core service studios.
        </p>
      </div>

      <div class="io-layers-table">
        @foreach($capabilityLayers as $row)
          <div class="io-layer-row">
            <span class="io-layer-code">{{ $row['layer'] }}</span>
            <div class="io-layer-main">
              <h3>{{ $row['title'] }}</h3>
              <p>{{ $row['description'] }}</p>
            </div>
            <div class="io-layer-sectors">
              <strong>Primary Verticals</strong>
              <span>{{ $row['sectors'] }}</span>
            </div>
            <a href="{{ $row['service_url'] }}" class="io-layer-link">
              <span>{{ $row['service_label'] }}</span>
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
        @endforeach
      </div>
    </div>
  </section>

  {{-- =========================================================================
       5. BESPOKE SECTOR CALLOUT BAND
       ========================================================================= --}}
  <section class="io-niche-band" aria-label="Custom industry solutions">
    <div class="io-container">
      <div class="io-niche-box">
        <div class="io-niche-copy">
          <h2>Operating in a Specialized or Hybrid Niche?</h2>
          <p>
            From agritech and legal workflows to B2B SaaS and multi-entity operations, we map software architecture and growth funnels directly around your domain rules.
          </p>
        </div>
        <div class="io-niche-actions">
          <a href="{{ route('industries.show', ['slug' => 'other-industries']) }}" class="io-btn-primary">
            <span>Explore Other Industries</span>
            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
          </a>
          <a href="{{ route('services.index') }}" class="io-btn-outline">
            <span>View All Services</span>
            <i class="fa-solid fa-shapes" aria-hidden="true"></i>
          </a>
        </div>
      </div>
    </div>
  </section>

</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var sectorTabs = document.querySelectorAll('[data-sector-tab]');
  var sectorPanels = document.querySelectorAll('[data-sector-panel]');

  sectorTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var slug = tab.getAttribute('data-sector-tab');

      sectorTabs.forEach(function (btn) {
        var selected = btn === tab;
        btn.classList.toggle('is-active', selected);
        btn.setAttribute('aria-selected', selected ? 'true' : 'false');
      });

      sectorPanels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-sector-panel') !== slug;
      });
    });
  });
});
</script>
@endpush
