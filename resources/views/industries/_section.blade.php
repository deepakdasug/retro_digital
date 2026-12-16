@php
    $heroImage = $heroImage ?? \App\Models\Industry::resolveImageUrl($industry->hero_image);
    $introImage = $introImage ?? \App\Models\Industry::resolveImageUrl($industry->intro_image);
    $spotlightImage = $spotlightImage ?? \App\Models\Industry::resolveImageUrl($industry->spotlight_image);

    $features = $features ?? collect($industry->features ?? [])->filter(fn ($item) => is_array($item) && (!empty($item['title']) || !empty($item['description'])))->values();
    $reasons = $reasons ?? collect($industry->reasons ?? [])->filter(fn ($item) => is_array($item) && (!empty($item['title']) || !empty($item['description'])))->values();
    $faqs = $faqs ?? collect($industry->faqs ?? [])->filter(fn ($item) => is_array($item) && !empty($item['question']) && !empty($item['answer']))->values();
    $isPreview = $isPreview ?? false;
@endphp

@switch($sectionKey)
    {{-- 01. ASYMMETRIC VISUAL-LEFT / COMMAND-RIGHT EDITORIAL LANDING HERO --}}
    @case('hero')
        <section class="ind-u-hero">
            <div class="ind-u-hero-glow" aria-hidden="true"></div>
            <div class="ind-u-hero-grid" aria-hidden="true"></div>

            <div class="ind-u-container">
                <div class="ind-u-hero-top">
                    <nav class="ind-u-crumb" aria-label="Breadcrumb">
                        <a href="{{ route('home') }}">Home</a>
                        <span aria-hidden="true">/</span>
                        <a href="{{ route('industries.index') }}">Industries</a>
                        <span aria-hidden="true">/</span>
                        <strong>{{ $industry->name }}</strong>
                    </nav>

                    <span class="ind-u-pill">
                        <i class="ind-u-dot" aria-hidden="true"></i>
                        {{ $industry->hero_eyebrow ?: ($industry->name . ' Solutions') }}
                    </span>
                </div>

                <div class="ind-u-hero-grid-main">
                    <div class="ind-u-hero-stage" data-ind-parallax>
                        <div class="ind-u-hero-media">
                            @if($heroImage)
                                <img src="{{ $heroImage }}" alt="{{ $industry->hero_title ?: $industry->name }}" loading="eager" fetchpriority="high" decoding="async">
                            @else
                                <div class="ind-u-hero-fallback">
                                    <i class="{{ $industry->icon ?: 'fa-solid fa-layer-group' }}" aria-hidden="true"></i>
                                    <span>{{ $industry->name }}</span>
                                </div>
                            @endif
                            <div class="ind-u-hero-scrim" aria-hidden="true"></div>
                        </div>

                        <div class="ind-u-hero-frame-tag">
                            <span class="ind-u-hero-frame-icon" aria-hidden="true">
                                <i class="{{ $industry->icon ?: 'fa-solid fa-layer-group' }}"></i>
                            </span>
                            <div>
                                <small>{{ strtoupper($industry->name) }}</small>
                                <strong>{{ $industry->intro_note_title ?: 'Full-Stack Industry Architecture' }}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="ind-u-hero-command">
                        <span class="ind-u-kicker ind-u-kicker--light">{{ $industry->hero_eyebrow ?: ($industry->name . ' Practice') }}</span>
                        <h1 class="ind-u-h1">{{ $industry->hero_title ?: $industry->name }}</h1>

                        @if($industry->hero_description ?: $industry->short_description)
                            <p class="ind-u-hero-desc">{{ $industry->hero_description ?: $industry->short_description }}</p>
                        @endif

                        <div class="ind-u-hero-actions">
                            <a href="{{ $industry->hero_cta_link ?: route('contact.page') . '#contact' }}" class="ind-u-btn ind-u-btn--primary">
                                <span>{{ $industry->hero_cta_text ?: 'Book a Consultation' }}</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>

                            @if($features->isNotEmpty() || !empty($industry->hero_secondary_link))
                                <a href="{{ $industry->hero_secondary_link ?: '#industry-features' }}" class="ind-u-btn ind-u-btn--outline">
                                    <span>{{ $industry->hero_secondary_text ?: 'Explore Capabilities' }}</span>
                                    <i class="fa-solid fa-arrow-down" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>

                        <dl class="ind-u-hero-facts">
                            <div>
                                <dt>SECTOR</dt>
                                <dd>{{ $industry->name }}</dd>
                            </div>
                            <div>
                                <dt>DELIVERY</dt>
                                <dd>{{ $industry->intro_note_title ?: 'Dedicated Engineering' }}</dd>
                            </div>
                            <div>
                                <dt>OWNERSHIP</dt>
                                <dd>100% Source IP</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="ind-u-hero-footer">
                    <span class="ind-u-mono">{{ $industry->hero_index_label ?: strtoupper($industry->name) . ' · RETROTECH DIGITAL' }}</span>
                    <nav class="ind-u-jump-nav" aria-label="Page sections">
                        @if(!empty($industry->intro_heading) || !empty($industry->intro_description))
                            <a href="#industry-overview"><span>01</span> Overview</a>
                        @endif
                        @if($features->isNotEmpty())
                            <a href="#industry-features"><span>02</span> Capabilities</a>
                        @endif
                        @if($reasons->isNotEmpty())
                            <a href="#industry-solutions"><span>03</span> Why Retrotech</a>
                        @endif
                        @if(!empty($industry->spotlight_heading) || !empty($industry->spotlight_description))
                            <a href="#industry-standards"><span>04</span> Standards</a>
                        @endif
                        @if($faqs->isNotEmpty())
                            <a href="#industry-faq"><span>05</span> FAQ</a>
                        @endif
                    </nav>
                </div>
            </div>
        </section>
        @break

    {{-- 02. EDITORIAL OFFSET OVERVIEW WITH INTEGRATED FOREST CAPTION BAR --}}
    @case('intro')
        @if($isPreview || !empty($industry->intro_heading) || !empty($industry->intro_description))
            <section class="ind-u-intro" id="industry-overview">
                <div class="ind-u-container">
                    <div class="ind-u-intro-grid">
                        <div class="ind-u-intro-copy" data-ind-reveal>
                            <span class="ind-u-kicker">01 // {{ $industry->intro_eyebrow ?: 'Sector Overview' }}</span>
                            <h2>{{ $industry->intro_heading ?: ('Built for ' . $industry->name) }}</h2>

                            @if(!empty($industry->intro_description))
                                <div class="ind-u-prose">
                                    @if(strip_tags($industry->intro_description) !== $industry->intro_description)
                                        {!! $industry->intro_description !!}
                                    @else
                                        @foreach(preg_split('/\R{2,}/', trim($industry->intro_description)) as $paragraph)
                                            <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                                        @endforeach
                                    @endif
                                </div>
                            @endif

                            @if(!empty($industry->intro_link_text))
                                <a href="{{ $industry->intro_link_url ?: route('contact.page') . '#contact' }}" class="ind-u-inline-link">
                                    <span>{{ $industry->intro_link_text }}</span>
                                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                </a>
                            @endif
                        </div>

                        <div class="ind-u-intro-stage" data-ind-reveal="wipe">
                            <div class="ind-u-intro-backdrop" aria-hidden="true"></div>
                            <div class="ind-u-intro-card">
                                <div class="ind-u-intro-photo">
                                    @if($introImage)
                                        <img src="{{ $introImage }}" alt="{{ $industry->intro_heading ?: $industry->name }}" loading="lazy">
                                    @else
                                        <div class="ind-u-intro-placeholder">
                                            <i class="{{ $industry->icon ?: 'fa-solid fa-layer-group' }}" aria-hidden="true"></i>
                                            <strong>{{ $industry->name }}</strong>
                                        </div>
                                    @endif
                                </div>

                                @if(!empty($industry->intro_note_title) || !empty($industry->intro_note_text))
                                    <div class="ind-u-intro-bar">
                                        <span class="ind-u-intro-bar-icon" aria-hidden="true">
                                            <i class="{{ $industry->icon ?: 'fa-solid fa-layer-group' }}"></i>
                                        </span>
                                        <div>
                                            @if(!empty($industry->intro_note_title))
                                                <strong>{{ $industry->intro_note_title }}</strong>
                                            @endif
                                            @if(!empty($industry->intro_note_text))
                                                <p>{{ $industry->intro_note_text }}</p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
        @break

    {{-- 03. CAPABILITIES — INTERACTIVE SPLIT DRAWER + STICKY FOREST SPOTLIGHT --}}
    @case('features')
        @if($isPreview || $features->isNotEmpty())
            <section class="ind-u-features" id="industry-features">
                <div class="ind-u-container">
                    <div class="ind-u-section-head" data-ind-reveal>
                        <div>
                            <span class="ind-u-kicker">02 // {{ $industry->features_eyebrow ?: 'Core Capabilities' }}</span>
                            <h2>{{ $industry->features_heading ?: ('What We Deliver for ' . $industry->name) }}</h2>
                        </div>
                        @if(!empty($industry->features_description))
                            <p>{{ $industry->features_description }}</p>
                        @endif
                    </div>

                    @if($features->isNotEmpty())
                        @php($firstFeature = $features->first())
                        <div class="ind-u-cap-split">
                            <div class="ind-u-cap-list" data-ind-cap-list>
                                @foreach($features as $index => $feature)
                                    @php($num = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT))
                                    @php($iconClass = !empty($feature['icon']) ? $feature['icon'] : 'fa-solid fa-cubes')
                                    <button
                                        type="button"
                                        class="ind-u-cap-item {{ $index === 0 ? 'is-active' : '' }}"
                                        data-ind-cap-item
                                        data-num="{{ $num }}"
                                        data-icon="{{ $iconClass }}"
                                        data-title="{{ $feature['title'] ?? '' }}"
                                        data-desc="{{ $feature['description'] ?? '' }}"
                                        aria-expanded="{{ $index === 0 ? 'true' : 'false' }}"
                                    >
                                        <div class="ind-u-cap-row">
                                            <span class="ind-u-cap-num">{{ $num }}</span>
                                            <span class="ind-u-cap-name">{{ $feature['title'] ?? '' }}</span>
                                            <span class="ind-u-cap-arrow" aria-hidden="true"><i class="fa-solid fa-arrow-right"></i></span>
                                        </div>
                                        <p class="ind-u-cap-inline-desc">{{ $feature['description'] ?? '' }}</p>
                                    </button>
                                @endforeach
                            </div>

                            <div class="ind-u-cap-spotlight-wrap" data-ind-reveal>
                                <div class="ind-u-cap-spotlight" data-ind-cap-spotlight aria-live="polite">
                                    <span class="ind-u-cap-bg-num" data-ind-cap-num aria-hidden="true">01</span>
                                    <div class="ind-u-cap-spot-top">
                                        <span class="ind-u-cap-spot-icon" data-ind-cap-icon aria-hidden="true">
                                            <i class="{{ !empty($firstFeature['icon']) ? $firstFeature['icon'] : 'fa-solid fa-cubes' }}"></i>
                                        </span>
                                        <span class="ind-u-cap-spot-tag">MODULE <span data-ind-cap-badge>01</span></span>
                                    </div>
                                    <h3 data-ind-cap-title>{{ $firstFeature['title'] ?? '' }}</h3>
                                    <p data-ind-cap-desc>{{ $firstFeature['description'] ?? '' }}</p>
                                    <div class="ind-u-cap-spot-foot">
                                        <span>{{ strtoupper($industry->name) }} ARCHITECTURE</span>
                                        <a href="#contact">Discuss this capability <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="ind-u-empty">No capabilities configured yet. Expand "Edit this section" below to add items.</p>
                    @endif
                </div>
            </section>
        @endif
        @break

    {{-- 04. WHY RETROTECH — DEEP FOREST STAGGERED ARCHITECTURAL GRID --}}
    @case('reasons')
        @if($isPreview || $reasons->isNotEmpty())
            <section class="ind-u-reasons" id="industry-solutions">
                <div class="ind-u-reasons-glow" aria-hidden="true"></div>
                <div class="ind-u-container">
                    <div class="ind-u-reasons-layout">
                        <div class="ind-u-reasons-aside" data-ind-reveal>
                            <span class="ind-u-kicker ind-u-kicker--light">03 // {{ $industry->reasons_eyebrow ?: 'Why Retrotech Digital' }}</span>
                            <h2>{{ $industry->reasons_heading ?: ('Engineered for ' . $industry->name . ' Teams') }}</h2>
                            @if(!empty($industry->reasons_description))
                                <p>{{ $industry->reasons_description }}</p>
                            @endif
                            <div class="ind-u-reasons-meter" aria-hidden="true">
                                <span></span>
                            </div>
                        </div>

                        <div class="ind-u-reasons-stagger">
                            @forelse($reasons as $index => $reason)
                                @php($num = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT))
                                <article class="ind-u-reason-block {{ $index % 2 === 1 ? 'is-offset' : '' }}" data-ind-reveal>
                                    <div class="ind-u-reason-head">
                                        <span class="ind-u-reason-num">{{ $num }}</span>
                                        <span class="ind-u-reason-line" aria-hidden="true"></span>
                                    </div>
                                    <h3>{{ $reason['title'] ?? '' }}</h3>
                                    <p>{{ $reason['description'] ?? '' }}</p>
                                </article>
                            @empty
                                <p class="ind-u-empty">No differentiation statements configured yet. Expand "Edit this section" below to add items.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        @endif
        @break

    {{-- 05. TECHNICAL SHOWCASE — OBSIDIAN COMPLIANCE VAULT + HORIZONTAL PIPELINE WORKSPACE --}}
    @case('spotlight')
        @if($isPreview || !empty($industry->spotlight_heading) || !empty($industry->spotlight_description))
            <section class="ind-u-spotlight" id="industry-standards">
                <div class="ind-u-container">
                    <div class="ind-u-section-head" data-ind-reveal>
                        <div>
                            <span class="ind-u-kicker">04 // {{ $industry->spotlight_eyebrow ?: 'Security & Architecture' }}</span>
                            <h2>{{ $industry->spotlight_heading ?: 'Enterprise Governance & Delivery Standards' }}</h2>
                        </div>
                        @if(!empty($industry->spotlight_description))
                            <p>{{ $industry->spotlight_description }}</p>
                        @endif
                    </div>

                    <div class="ind-u-arch-board" data-ind-reveal>
                        <aside class="ind-u-arch-vault">
                            <div class="ind-u-arch-vault-head">
                                <span class="ind-u-arch-vault-badge">
                                    <i class="ind-u-dot" aria-hidden="true"></i>
                                    Verified Standard
                                </span>
                                <span class="ind-u-arch-vault-sector">{{ strtoupper($industry->name) }}</span>
                            </div>

                            <div class="ind-u-arch-frame">
                                @if($spotlightImage)
                                    <img src="{{ $spotlightImage }}" alt="{{ $industry->spotlight_heading ?: ($industry->name . ' standards') }}" loading="lazy">
                                @else
                                    <img src="{{ asset('assets/images/certificate.webp') }}" alt="{{ $industry->spotlight_heading ?: 'Retrotech Digital delivery standards' }}" loading="lazy">
                                @endif
                            </div>

                            <ul class="ind-u-arch-guarantees">
                                <li>
                                    <span class="ind-u-arch-g-icon" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
                                    <div>
                                        <strong>Least-Privilege RBAC</strong>
                                        <small>Scoped team, vendor &amp; admin roles</small>
                                    </div>
                                </li>
                                <li>
                                    <span class="ind-u-arch-g-icon" aria-hidden="true"><i class="fa-solid fa-code-branch"></i></span>
                                    <div>
                                        <strong>Resilient API Boundaries</strong>
                                        <small>Validated payloads &amp; signed webhooks</small>
                                    </div>
                                </li>
                                <li>
                                    <span class="ind-u-arch-g-icon" aria-hidden="true"><i class="fa-solid fa-lock"></i></span>
                                    <div>
                                        <strong>Encrypted Transport</strong>
                                        <small>TLS 1.3 &amp; isolated credential vaults</small>
                                    </div>
                                </li>
                            </ul>
                        </aside>

                        <div class="ind-u-arch-workspace">
                            <div class="ind-u-arch-tabs" role="tablist" aria-label="System Architecture Layers">
                                <button type="button" class="ind-u-arch-tab is-active" data-ind-arch-tab="edge" role="tab" aria-selected="true">
                                    <span class="ind-u-arch-code">01</span>
                                    <strong>Edge &amp; Presentation</strong>
                                    <small>CDN · Web Vitals · TLS 1.3</small>
                                </button>
                                <button type="button" class="ind-u-arch-tab" data-ind-arch-tab="api" role="tab" aria-selected="false">
                                    <span class="ind-u-arch-code">02</span>
                                    <strong>API &amp; RBAC Gateway</strong>
                                    <small>Permissions · Validation · Sync</small>
                                </button>
                                <button type="button" class="ind-u-arch-tab" data-ind-arch-tab="data" role="tab" aria-selected="false">
                                    <span class="ind-u-arch-code">03</span>
                                    <strong>Data &amp; Audit Vault</strong>
                                    <small>Schemas · Backups · 100% IP</small>
                                </button>
                            </div>

                            <div class="ind-u-arch-readout" aria-live="polite">
                                <div class="ind-u-arch-detail is-active" data-ind-arch-detail="edge">
                                    <div class="ind-u-arch-detail-head">
                                        <span class="ind-u-arch-tag">LAYER 01 // PRESENTATION &amp; EDGE</span>
                                        <span class="ind-u-arch-status">Edge Optimized</span>
                                    </div>
                                    <h3>Edge &amp; Presentation Layer</h3>
                                    <p>Sub-second responsive interfaces, clean semantic HTML, automated Schema.org structured data, and edge-cached assets engineered for high organic discoverability and conversion.</p>
                                    <div class="ind-u-arch-specs">
                                        <div>
                                            <span>Asset Delivery</span>
                                            <strong>Edge CDN &amp; HTTP/3</strong>
                                        </div>
                                        <div>
                                            <span>Search &amp; Schema</span>
                                            <strong>JSON-LD &amp; SSR Meta</strong>
                                        </div>
                                        <div>
                                            <span>Performance</span>
                                            <strong>Core Web Vitals Ready</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="ind-u-arch-detail" data-ind-arch-detail="api">
                                    <div class="ind-u-arch-detail-head">
                                        <span class="ind-u-arch-tag">LAYER 02 // APPLICATION &amp; INTEGRATIONS</span>
                                        <span class="ind-u-arch-status">Access Guarded</span>
                                    </div>
                                    <h3>API &amp; RBAC Gateway</h3>
                                    <p>Least-privilege role permissions, server-side request validation, CSRF protection, and resilient connectors for ERPNext, Salesforce, payment gateways, and WhatsApp Business APIs.</p>
                                    <div class="ind-u-arch-specs">
                                        <div>
                                            <span>Authorization</span>
                                            <strong>Granular Role Policies</strong>
                                        </div>
                                        <div>
                                            <span>Integrations</span>
                                            <strong>ERP, CRM &amp; Payment Sync</strong>
                                        </div>
                                        <div>
                                            <span>Security Controls</span>
                                            <strong>CSRF &amp; Signed Webhooks</strong>
                                        </div>
                                    </div>
                                </div>

                                <div class="ind-u-arch-detail" data-ind-arch-detail="data">
                                    <div class="ind-u-arch-detail-head">
                                        <span class="ind-u-arch-tag">LAYER 03 // DATA &amp; GOVERNANCE</span>
                                        <span class="ind-u-arch-status">Full Ownership</span>
                                    </div>
                                    <h3>Core Data &amp; Audit Vault</h3>
                                    <p>Normalized relational schemas, encrypted credential boundaries, audit-ready operational logs, and complete source-code intellectual property handover without vendor lock-in.</p>
                                    <div class="ind-u-arch-specs">
                                        <div>
                                            <span>Persistence</span>
                                            <strong>Normalized Relational DB</strong>
                                        </div>
                                        <div>
                                            <span>Governance</span>
                                            <strong>Audit Trail &amp; Backups</strong>
                                        </div>
                                        <div>
                                            <span>IP Handover</span>
                                            <strong>100% Client Source Code</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        @endif
        @break

    {{-- 06. EDITORIAL SPLIT FAQ ACCORDION --}}
    @case('faq')
        @if($isPreview || $faqs->isNotEmpty())
            <section class="ind-u-faq" id="industry-faq">
                <div class="ind-u-container">
                    <div class="ind-u-faq-grid">
                        <div class="ind-u-faq-aside" data-ind-reveal>
                            <span class="ind-u-kicker">05 // {{ $industry->faq_eyebrow ?: 'Common Questions' }}</span>
                            <h2>{{ $industry->faq_heading ?: ($industry->name . ' FAQs') }}</h2>
                            @if(!empty($industry->faq_description))
                                <p>{{ $industry->faq_description }}</p>
                            @endif

                            <div class="ind-u-faq-card">
                                <span class="ind-u-faq-card-icon" aria-hidden="true"><i class="fa-regular fa-comments"></i></span>
                                <div>
                                    <strong>Need specifics for your workflows?</strong>
                                    <a href="#contact">Ask our engineering team <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                                </div>
                            </div>
                        </div>

                        <div class="ind-u-faq-list" data-ind-reveal>
                            @forelse($faqs as $index => $faq)
                                <details class="ind-u-acc-item" {{ $index === 0 ? 'open' : '' }}>
                                    <summary>
                                        <span class="ind-u-acc-num">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="ind-u-acc-q">{{ $faq['question'] }}</span>
                                        <span class="ind-u-acc-plus" aria-hidden="true"><i class="fa-solid fa-plus"></i></span>
                                    </summary>
                                    <div class="ind-u-acc-a">
                                        <p>{{ $faq['answer'] }}</p>
                                    </div>
                                </details>
                            @empty
                                <p class="ind-u-empty">No FAQs configured yet. Expand "Edit this section" below to add questions.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </section>
        @endif
        @break

    {{-- 07. FINAL CTA — SCULPTED FOREST BRIDGE INTO SHARED CONTACT SECTION --}}
    @case('cta')
        <section class="ind-u-cta">
            <div class="ind-u-container">
                <div class="ind-u-cta-stage" data-ind-reveal>
                    <div class="ind-u-cta-rings" aria-hidden="true"></div>
                    <div class="ind-u-cta-copy">
                        <span class="ind-u-kicker ind-u-kicker--light">06 // {{ $industry->cta_eyebrow ?: 'Start a Conversation' }}</span>
                        <h2>{{ $industry->cta_heading ?: ('Ready to modernize your ' . strtolower($industry->name) . ' stack?') }}</h2>
                        <p>{{ $industry->cta_description ?: 'Speak with our product, engineering, and digital growth specialists to map out a solution tailored to your workflows.' }}</p>
                    </div>

                    <div class="ind-u-cta-actions">
                        <a href="{{ $industry->cta_primary_link ?: route('contact.page') . '#contact' }}" class="ind-u-btn ind-u-btn--primary">
                            <span>{{ $industry->cta_primary_text ?: 'Schedule Discovery Call' }}</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>

                        @if(!empty($industry->cta_whatsapp_text) || !empty($industry->cta_whatsapp_link))
                            <a href="{{ $industry->cta_whatsapp_link ?: 'https://wa.me/919910836538' }}" target="_blank" rel="noopener noreferrer" class="ind-u-btn ind-u-btn--wa">
                                <i class="fa-brands fa-whatsapp" aria-hidden="true"></i>
                                <span>{{ $industry->cta_whatsapp_text ?: 'Chat on WhatsApp' }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </section>
        @break
@endswitch
