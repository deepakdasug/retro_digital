@extends('layouts.app')

@section('title', 'IT, Software & Digital Marketing Services | Retrotech Digital')
@section('description', 'Explore all 15 Retrotech Digital services across Tech Development and Digital Marketing: web apps, mobile apps, SaaS, APIs, Salesforce & ERPNext, WhatsApp automation, SEO, and paid media.')
@section('keywords', 'IT services, web development, mobile app development, SaaS application, API development, WhatsApp integration, SEO services, paid marketing, Retrotech Digital')
@section('canonical', route('services.index'))
@section('og_image', asset('assets/images/enterprise.webp'))

@push('head')
@php
    $allPracticeItems = collect($studios)->flatMap(fn (array $studio) => $studio['items'])->values();
    $servicesCatalogSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        '@id' => route('services.index') . '#services-collection',
        'name' => 'Retrotech Digital Services Directory',
        'description' => 'End-to-end Tech Development and Digital Marketing services delivered by Retrotech Digital.',
        'url' => route('services.index'),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => $allPracticeItems->count(),
            'itemListElement' => $allPracticeItems->map(fn (array $item, int $index) => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $item['title'],
                'url' => $item['url'],
            ])->all(),
        ],
    ];
@endphp
<script type="application/ld+json">@json($servicesCatalogSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)</script>
@endpush

@push('styles')
<link rel="stylesheet" href="{{ asset('css/services-overview.css') }}?v={{ filemtime(public_path('css/services-overview.css')) }}">
@endpush

@section('content')
<main class="srv-overview" id="servicesOverviewMain">

  {{-- =========================================================================
       1. ARCHITECTURAL BLUEPRINT MASTHEAD
       ========================================================================= --}}
  <section class="so-masthead" aria-labelledby="services-page-heading">
    <div class="so-container so-masthead-inner">
      <div class="so-microbar">
        <nav class="so-breadcrumb" aria-label="Breadcrumb">
          <a href="{{ route('home') }}"><i class="fa-solid fa-house" aria-hidden="true"></i> Home</a>
          <span class="so-sep" aria-hidden="true">/</span>
          <span class="so-current">Services</span>
        </nav>

        <div class="so-catalog-meta">
          <span class="so-catalog-dot" aria-hidden="true"></span>
          <span>{{ $allPracticeItems->count() }} Specialized Practices &bull; {{ count($studios) }} Core Studios</span>
        </div>
      </div>

      <div class="so-masthead-grid">
        <div class="so-masthead-copy">
          <span class="so-eyebrow">Service Architecture</span>
          <h1 class="so-hero-title" id="services-page-heading">
            Engineering &amp; Growth Services <span>Built as Connected Systems.</span>
          </h1>
          <p class="so-hero-lead">
            Instead of isolated vendors for software, automation, and demand generation, Retrotech Digital aligns full-stack engineering and measurable marketing under one accountable delivery standard.
          </p>
          <div class="so-hero-actions">
            <a href="#contact" class="so-btn-primary">
              <span>Start a Project Scope</span>
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
            <a href="#service-directory" class="so-btn-outline">
              <span>Browse Practice Directory</span>
              <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
            </a>
          </div>
        </div>

        <div class="so-matrix-2x2" aria-label="Core capability pillars">
          <article class="so-matrix-cell">
            <span class="so-matrix-num">01 / ENGINEERING</span>
            <h2 class="so-matrix-title">Web, Mobile &amp; SaaS</h2>
            <p class="so-matrix-desc">Production web platforms, cross-platform apps, and multi-tenant cloud software built for speed.</p>
          </article>
          <article class="so-matrix-cell">
            <span class="so-matrix-num">02 / ACQUISITION</span>
            <h2 class="so-matrix-title">Search, Paid &amp; Content</h2>
            <p class="so-matrix-desc">Technical SEO, disciplined ad testing, and conversion copy designed to compound qualified demand.</p>
          </article>
          <article class="so-matrix-cell">
            <span class="so-matrix-num">03 / AUTOMATION</span>
            <h2 class="so-matrix-title">WhatsApp, CRM &amp; APIs</h2>
            <p class="so-matrix-desc">Official Meta Cloud API flows, Salesforce &amp; ERPNext customization, and clean data connectors.</p>
          </article>
          <article class="so-matrix-cell">
            <span class="so-matrix-num">04 / GOVERNANCE</span>
            <h2 class="so-matrix-title">100% IP &amp; Weekly Sprints</h2>
            <p class="so-matrix-desc">Transparent milestone delivery, full source ownership handover, and proactive SLA support.</p>
          </article>
        </div>
      </div>

      <div class="so-masthead-bar" role="region" aria-label="Filter service directory">
        <div class="so-studio-tabs" role="tablist" aria-label="Studio filter">
          <button type="button" class="so-studio-tab is-active" data-studio-filter="all" role="tab" aria-selected="true">
            <span>All Practices</span>
            <span class="so-tab-count">{{ $allPracticeItems->count() }}</span>
          </button>
          @foreach($studios as $studio)
            <button type="button" class="so-studio-tab" data-studio-filter="{{ $studio['key'] }}" role="tab" aria-selected="false">
              <span>{{ $studio['title'] }}</span>
              <span class="so-tab-count">{{ count($studio['items']) }}</span>
            </button>
          @endforeach
        </div>

        <div class="so-filter-input-wrap">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <input
            type="search"
            id="serviceDirectorySearch"
            class="so-filter-input"
            placeholder="Filter by service or capability (e.g. API, SEO, CRM)..."
            aria-label="Filter services by keyword">
          <button type="button" id="serviceFilterClear" class="so-filter-clear" aria-label="Clear filter">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
        </div>
      </div>
    </div>
  </section>

  {{-- =========================================================================
       2. STICKY DISCIPLINE RAIL + HORIZONTAL PRACTICE LEDGER
       ========================================================================= --}}
  <section class="so-directory-section" id="service-directory" aria-label="Complete Services Directory">
    <div class="so-container">
      <div class="so-directory-layout">

        {{-- Left Sticky Rail --}}
        <aside class="so-rail" aria-label="Studio navigation and standards">
          <nav class="so-rail-nav" aria-label="Jump to studio">
            <span class="so-rail-label">Practice Studios</span>
            <ul class="so-rail-links">
              @foreach($studios as $index => $studio)
                <li>
                  <a href="#studio-{{ $studio['key'] }}" class="so-rail-link {{ $index === 0 ? 'is-current' : '' }}" data-rail-target="studio-{{ $studio['key'] }}">
                    <span><span class="so-rail-num">{{ $studio['number'] }}</span>{{ str_replace(' Studio', '', $studio['title']) }}</span>
                    <span class="so-rail-pill">{{ count($studio['items']) }}</span>
                  </a>
                </li>
              @endforeach
            </ul>
          </nav>

          <div class="so-rail-stats">
            <span class="so-rail-label">Delivery Standard</span>
            <ul class="so-rail-stat-list">
              <li><span>Consultation SLA</span><strong>&lt; 2 Hours</strong></li>
              <li><span>Source Code &amp; Assets</span><strong>100% Client IP</strong></li>
              <li><span>Sprint Cadence</span><strong>Weekly Demos</strong></li>
              <li><span>Production Uptime</span><strong>99.98% Target</strong></li>
            </ul>
          </div>

          <div class="so-rail-advisory">
            <h3>Unsure where to start?</h3>
            <p>Share your goal in a 20-minute discovery call and our leads will map out the leanest path.</p>
            <a href="#contact" class="so-rail-cta">
              <span>Request Architecture Call</span>
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
        </aside>

        {{-- Right Studio Dossiers --}}
        <div class="so-dossiers" id="serviceDossiers">
          @foreach($studios as $studio)
            <div class="so-studio-block" id="studio-{{ $studio['key'] }}" data-studio-block="{{ $studio['key'] }}">
              <header class="so-studio-header">
                <div>
                  <span class="so-studio-kicker">{{ $studio['number'] }} &bull; {{ $studio['kicker'] }}</span>
                  <h2 class="so-studio-title">{{ $studio['title'] }}</h2>
                  <p class="so-studio-desc">{{ $studio['description'] }}</p>
                </div>
                <span class="so-studio-count" data-studio-visible-count>{{ count($studio['items']) }} Services</span>
              </header>

              @if(!empty($studio['lead']))
                @php($lead = $studio['lead'])
                <article
                  class="so-lead-card"
                  data-service-item
                  data-studio="{{ $studio['key'] }}"
                  data-search="{{ strtolower($lead['title'] . ' ' . $lead['eyebrow'] . ' ' . $lead['summary'] . ' ' . implode(' ', $lead['deliverables'])) }}">
                  <div class="so-lead-copy">
                    <div>
                      <div class="so-lead-top">
                        <span class="so-lead-badge"><i class="fa-solid fa-star" aria-hidden="true"></i> {{ $lead['eyebrow'] }}</span>
                        <span class="so-lead-icon" aria-hidden="true"><i class="{{ $lead['icon'] }}"></i></span>
                      </div>
                      <h3 class="so-lead-title">
                        <a href="{{ $lead['url'] }}">{{ $lead['title'] }}</a>
                      </h3>
                      <p class="so-lead-summary">{{ $lead['summary'] }}</p>
                    </div>

                    <div class="so-lead-deliverables">
                      @foreach($lead['deliverables'] as $tag)
                        <span>{{ $tag }}</span>
                      @endforeach
                    </div>

                    <div class="so-lead-footer">
                      <span class="so-lead-outcome">{{ $lead['outcome'] }}</span>
                      <a href="{{ $lead['url'] }}" class="so-explore-link">
                        <span>Explore {{ $lead['title'] }}</span>
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                      </a>
                    </div>
                  </div>

                  <div class="so-lead-media">
                    <img src="{{ asset($studio['lead_image']) }}" alt="{{ $lead['title'] }} by Retrotech Digital" loading="lazy" decoding="async">
                    <div class="so-lead-media-caption">
                      <span>{{ $studio['lead_badge'] }}</span>
                      <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </div>
                  </div>
                </article>
              @endif

              <div class="so-ledger-grid">
                @foreach($studio['ledger'] as $item)
                  <article
                    class="so-ledger-item"
                    data-service-item
                    data-studio="{{ $studio['key'] }}"
                    data-search="{{ strtolower($item['title'] . ' ' . $item['eyebrow'] . ' ' . $item['summary'] . ' ' . implode(' ', $item['deliverables'])) }}">
                    <div class="so-ledger-head">
                      <div class="so-ledger-id">
                        <span class="so-ledger-icon" aria-hidden="true"><i class="{{ $item['icon'] }}"></i></span>
                        <div>
                          <span class="so-ledger-eyebrow">{{ $item['eyebrow'] }}</span>
                          <h3 class="so-ledger-title">
                            <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                          </h3>
                        </div>
                      </div>
                      <a href="{{ $item['url'] }}" class="so-ledger-arrow" aria-label="Explore {{ $item['title'] }}">
                        <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                      </a>
                    </div>

                    <p class="so-ledger-summary">{{ $item['summary'] }}</p>

                    <div class="so-ledger-foot">
                      <div class="so-ledger-tags">
                        @foreach($item['deliverables'] as $tag)
                          <span>{{ $tag }}</span>
                        @endforeach
                      </div>
                      <span class="so-ledger-outcome">{{ $item['outcome'] }}</span>
                    </div>
                  </article>
                @endforeach
              </div>
            </div>
          @endforeach

          <div class="so-empty-state" id="serviceEmptyState" hidden>
            <h3>No matching services found</h3>
            <p>Try clearing your filter or switching back to all practices to view every capability.</p>
            <button type="button" class="so-btn-primary" id="serviceEmptyReset">
              <span>Show All {{ $allPracticeItems->count() }} Services</span>
              <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </section>

  {{-- =========================================================================
       3. DARK FOREST INTERACTIVE ENGAGEMENT WORKBENCH
       ========================================================================= --}}
  <section class="so-workbench-section" aria-labelledby="workbench-heading">
    <div class="so-container">
      <div class="so-workbench-head">
        <div>
          <span class="so-workbench-kicker">Solution Pairing</span>
          <h2 class="so-workbench-title" id="workbench-heading">Match Your Goal to the Right Service Stack</h2>
        </div>
        <p class="so-workbench-sub">
          Most client engagements combine two or more disciplines. Select a business priority below to see how our teams pair them.
        </p>
      </div>

      <div class="so-workbench-tabs" role="tablist" aria-label="Engagement scenarios">
        @foreach($scenarios as $idx => $scenario)
          <button
            type="button"
            class="so-wb-tab {{ $idx === 0 ? 'is-active' : '' }}"
            role="tab"
            id="wb-tab-{{ $scenario['id'] }}"
            aria-controls="wb-panel-{{ $scenario['id'] }}"
            aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"
            data-wb-target="{{ $scenario['id'] }}">
            {{ $scenario['tab'] }}
          </button>
        @endforeach
      </div>

      @foreach($scenarios as $idx => $scenario)
        <div
          class="so-wb-panel"
          id="wb-panel-{{ $scenario['id'] }}"
          role="tabpanel"
          aria-labelledby="wb-tab-{{ $scenario['id'] }}"
          data-wb-panel="{{ $scenario['id'] }}"
          @if($idx !== 0) hidden @endif>
          <div>
            <span class="so-wb-eyebrow">{{ $scenario['eyebrow'] }}</span>
            <h3 class="so-wb-headline">{{ $scenario['headline'] }}</h3>
            <p class="so-wb-desc">{{ $scenario['description'] }}</p>

            <div class="so-wb-meta">
              <span><i class="fa-regular fa-clock" aria-hidden="true"></i> {{ $scenario['timeline'] }}</span>
              <span><i class="fa-solid fa-bullseye" aria-hidden="true"></i> {{ $scenario['outcome'] }}</span>
            </div>

            <ul class="so-wb-checklist">
              @foreach($scenario['checklist'] as $point)
                <li><i class="fa-solid fa-circle-check" aria-hidden="true"></i><span>{{ $point }}</span></li>
              @endforeach
            </ul>
          </div>

          <div class="so-wb-stack-box">
            <span class="so-wb-stack-label">Recommended Service Stack</span>
            <div class="so-wb-stack-list">
              @foreach($scenario['stack'] as $stackItem)
                <a href="{{ $stackItem['url'] }}" class="so-wb-stack-item">
                  <span class="so-wb-stack-left">
                    <i class="{{ $stackItem['icon'] }}" aria-hidden="true"></i>
                    <span>
                      <strong>{{ $stackItem['title'] }}</strong>
                      <small>{{ $stackItem['outcome'] }}</small>
                    </span>
                  </span>
                  <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
              @endforeach
            </div>
            <a href="#contact" class="so-wb-stack-cta">
              <span>Scope This Stack With Our Team</span>
              <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
          </div>
        </div>
      @endforeach
    </div>
  </section>

  {{-- =========================================================================
       4. CONNECTED 4-STAGE DELIVERY PIPELINE
       ========================================================================= --}}
  <section class="so-pipeline-section" aria-labelledby="pipeline-heading">
    <div class="so-container">
      <div class="so-section-head">
        <div>
          <span class="so-eyebrow">Execution Rhythm</span>
          <h2 class="so-section-title" id="pipeline-heading">How Every Service Engagement Moves Forward</h2>
        </div>
        <p class="so-section-sub">
          Clear milestones, weekly staging visibility, and clean documentation from the first discovery call to long-term support.
        </p>
      </div>

      <div class="so-pipeline-rail">
        @foreach($pipelineSteps as $stage)
          <article class="so-stage-card">
            <div class="so-stage-top">
              <span class="so-stage-node">{{ $stage['step'] }}</span>
              <span class="so-stage-artifact">{{ $stage['artifact'] }}</span>
            </div>
            <h3 class="so-stage-title">{{ $stage['title'] }}</h3>
            <p class="so-stage-desc">{{ $stage['description'] }}</p>
          </article>
        @endforeach
      </div>
    </div>
  </section>

  {{-- =========================================================================
       5. SECTOR ALIGNMENT STRIP (INDUSTRIES WE SERVE)
       ========================================================================= --}}
  <section class="so-sectors-section" aria-labelledby="sectors-heading">
    <div class="so-container">
      <div class="so-section-head">
        <div>
          <span class="so-eyebrow">Domain Context</span>
          <h2 class="so-section-title" id="sectors-heading">Services Tailored to Your Industry</h2>
        </div>
        <p class="so-section-sub">
          Explore how we adapt software engineering and digital acquisition for specific sector workflows and compliance realities.
        </p>
      </div>

      <div class="so-sectors-grid">
        @foreach($industries as $industry)
          <a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" class="so-sector-chip">
            <span class="so-sector-chip-left">
              <i class="{{ $industry->icon ?: 'fa-solid fa-layer-group' }}" aria-hidden="true"></i>
              <span>{{ $industry->name }}</span>
            </span>
            <i class="fa-solid fa-arrow-right so-chip-arrow" aria-hidden="true"></i>
          </a>
        @endforeach
      </div>
    </div>
  </section>

</main>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var studioTabs = document.querySelectorAll('[data-studio-filter]');
  var studioBlocks = document.querySelectorAll('[data-studio-block]');
  var serviceItems = document.querySelectorAll('[data-service-item]');
  var searchInput = document.getElementById('serviceDirectorySearch');
  var clearBtn = document.getElementById('serviceFilterClear');
  var emptyState = document.getElementById('serviceEmptyState');
  var emptyReset = document.getElementById('serviceEmptyReset');
  var activeStudio = 'all';

  function applyDirectoryFilters() {
    var query = (searchInput ? searchInput.value : '').trim().toLowerCase();
    var totalVisible = 0;

    if (clearBtn) {
      clearBtn.classList.toggle('is-visible', query.length > 0);
    }

    studioBlocks.forEach(function (block) {
      var studioKey = block.getAttribute('data-studio-block');
      var studioAllowed = activeStudio === 'all' || activeStudio === studioKey;
      var blockVisibleCount = 0;

      block.querySelectorAll('[data-service-item]').forEach(function (item) {
        var text = item.getAttribute('data-search') || '';
        var matchesQuery = query === '' || text.indexOf(query) !== -1;
        var show = studioAllowed && matchesQuery;
        item.hidden = !show;
        if (show) {
          blockVisibleCount += 1;
          totalVisible += 1;
        }
      });

      block.hidden = blockVisibleCount === 0;
      var counterEl = block.querySelector('[data-studio-visible-count]');
      if (counterEl) {
        counterEl.textContent = blockVisibleCount + (blockVisibleCount === 1 ? ' Service' : ' Services');
      }
    });

    if (emptyState) {
      emptyState.hidden = totalVisible > 0;
    }
  }

  studioTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      activeStudio = tab.getAttribute('data-studio-filter') || 'all';
      studioTabs.forEach(function (btn) {
        var selected = btn === tab;
        btn.classList.toggle('is-active', selected);
        btn.setAttribute('aria-selected', selected ? 'true' : 'false');
      });
      applyDirectoryFilters();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyDirectoryFilters);
  }

  function resetDirectoryFilters() {
    activeStudio = 'all';
    if (searchInput) {
      searchInput.value = '';
    }
    studioTabs.forEach(function (btn) {
      var selected = btn.getAttribute('data-studio-filter') === 'all';
      btn.classList.toggle('is-active', selected);
      btn.setAttribute('aria-selected', selected ? 'true' : 'false');
    });
    applyDirectoryFilters();
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', resetDirectoryFilters);
  }
  if (emptyReset) {
    emptyReset.addEventListener('click', resetDirectoryFilters);
  }

  // Engagement Workbench tabs
  var wbTabs = document.querySelectorAll('[data-wb-target]');
  var wbPanels = document.querySelectorAll('[data-wb-panel]');
  wbTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      var target = tab.getAttribute('data-wb-target');
      wbTabs.forEach(function (btn) {
        var selected = btn === tab;
        btn.classList.toggle('is-active', selected);
        btn.setAttribute('aria-selected', selected ? 'true' : 'false');
      });
      wbPanels.forEach(function (panel) {
        panel.hidden = panel.getAttribute('data-wb-panel') !== target;
      });
    });
  });

  // Sticky rail active state observer
  var railLinks = document.querySelectorAll('[data-rail-target]');
  if ('IntersectionObserver' in window && railLinks.length > 0) {
    var railObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var id = entry.target.id;
        railLinks.forEach(function (link) {
          link.classList.toggle('is-current', link.getAttribute('data-rail-target') === id);
        });
      });
    }, { rootMargin: '-25% 0px -60% 0px', threshold: 0.05 });

    studioBlocks.forEach(function (block) {
      railObserver.observe(block);
    });
  }
});
</script>
@endpush
