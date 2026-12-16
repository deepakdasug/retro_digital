<?php

namespace App\Http\Controllers;

use App\Models\Industry;

class IndustryController extends Controller
{
    public function index()
    {
        $dbIndustries = Industry::published()
            ->ordered()
            ->get(['slug', 'name', 'features', 'icon', 'hero_title', 'hero_image',
                'short_description', 'hero_description'])
            ->keyBy('slug');

        $catalog = collect($this->industryCatalog())->map(function (array $item, int $idx) use ($dbIndustries) {
            $db = $dbIndustries->get($item['slug']);
            $features = collect($db?->features ?: $item['highlights'])
                ->filter(fn ($f) => is_array($f) && !empty($f['title']))
                ->take(3)
                ->map(fn ($f) => [
                    'icon' => $f['icon'] ?? 'fa-solid fa-circle-check',
                    'title' => $f['title'],
                    'description' => $f['description'] ?? '',
                ])
                ->values()
                ->all();

            return [
                'number' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'slug' => $item['slug'],
                'name' => $db?->name ?: $item['name'],
                'icon' => $db?->icon ?: $item['icon'],
                'cluster' => $item['cluster'],
                'cluster_label' => $item['cluster_label'],
                'headline' => $db?->hero_title ?: $item['headline'],
                'short_description' => $db?->short_description ?: $item['short_description'],
                'image' => Industry::resolveImageUrl($db?->hero_image ?: $item['image'], 'assets/images/enterprise.webp'),
                'highlights' => $features,
                'url' => route('industries.show', ['slug' => $item['slug']]),
            ];
        })->values();

        // Include any additional published custom industries created via admin beyond the 12 core slugs
        $knownSlugs = $catalog->pluck('slug')->all();
        $extraIndustries = $dbIndustries->reject(fn (Industry $ind) => in_array($ind->slug, $knownSlugs, true))
            ->values()
            ->map(function (Industry $ind, int $offset) use ($catalog) {
                $features = collect($ind->features ?? [])
                    ->filter(fn ($f) => is_array($f) && !empty($f['title']))
                    ->take(3)
                    ->map(fn ($f) => [
                        'icon' => $f['icon'] ?? 'fa-solid fa-circle-check',
                        'title' => $f['title'],
                        'description' => $f['description'] ?? '',
                    ])
                    ->values()
                    ->all();

                return [
                    'number' => str_pad((string) ($catalog->count() + $offset + 1), 2, '0', STR_PAD_LEFT),
                    'slug' => $ind->slug,
                    'name' => $ind->name,
                    'icon' => $ind->icon ?: 'fa-solid fa-layer-group',
                    'cluster' => 'specialized',
                    'cluster_label' => 'Specialized & Regulated',
                    'headline' => $ind->hero_title ?: ($ind->name . ' Digital Solutions'),
                    'short_description' => $ind->short_description ?: ($ind->hero_description ?: ''),
                    'image' => Industry::resolveImageUrl($ind->hero_image, 'assets/images/enterprise.webp'),
                    'highlights' => $features,
                    'url' => route('industries.show', ['slug' => $ind->slug]),
                ];
            });

        $industries = $catalog->concat($extraIndustries)->values();

        $clusters = [
            [
                'key' => 'commerce',
                'code' => 'CLUSTER 01',
                'title' => 'Commerce, Lifestyle & Media',
                'summary' => 'Direct-to-consumer storefronts, booking engines, and high-traffic audience platforms.',
                'items' => $industries->where('cluster', 'commerce')->values()->all(),
            ],
            [
                'key' => 'industrial',
                'code' => 'CLUSTER 02',
                'title' => 'Industrial, Property & Logistics',
                'summary' => 'Dealer portals, ERPNext & CRM bridges, fleet tracking, and field operations.',
                'items' => $industries->where('cluster', 'industrial')->values()->all(),
            ],
            [
                'key' => 'specialized',
                'code' => 'CLUSTER 03',
                'title' => 'Healthcare, Finance & Learning',
                'summary' => 'Role-governed portals, digital onboarding, LMS platforms, and custom architectures.',
                'items' => $industries->where('cluster', 'specialized')->values()->all(),
            ],
        ];

        $capabilityLayers = $this->capabilityLayers();

        return view('industries.index', [
            'industries' => $industries->all(),
            'clusters' => $clusters,
            'capabilityLayers' => $capabilityLayers,
        ]);
    }

    public function show(string $slug)
    {
        if (ctype_digit($slug)) {
            $page = Industry::find((int) $slug);

            if ($page) {
                return redirect()->route('industries.show', ['slug' => $page->slug], 301);
            }
        }

        $industry = Industry::published()
            ->with(['sections' => fn ($query) => $query->where('is_active', true)->orderBy('view_order')->orderBy('id')])
            ->where('slug', $slug)
            ->firstOrFail();

        return view('industries.layout', compact('industry'));
    }

    private function industryCatalog(): array
    {
        return [
            [
                'slug' => 'ecommerce-multivendor',
                'name' => 'Ecommerce & Multivendor',
                'icon' => 'fa-solid fa-cart-shopping',
                'cluster' => 'commerce',
                'cluster_label' => 'Commerce & Lifestyle',
                'headline' => 'Commerce platforms built for speed, scale, and conversion.',
                'short_description' => 'High-converting storefronts, multi-vendor marketplaces, headless checkout, and automated inventory & CRM workflows.',
                'image' => 'assets/images/tech-development/web-development.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-store', 'title' => 'Multi-Vendor Portals', 'description' => 'Seller onboarding, split commissions, and automated settlement reports.'],
                    ['icon' => 'fa-solid fa-boxes-stacked', 'title' => 'ERP & WMS Sync', 'description' => 'Two-way inventory, SKU pricing, and warehouse dispatch sync.'],
                    ['icon' => 'fa-brands fa-whatsapp', 'title' => 'WhatsApp Order Automation', 'description' => 'Cart recovery, COD confirmation, and live tracking notifications.'],
                ],
            ],
            [
                'slug' => 'real-estate-and-construction',
                'name' => 'Real Estate & Construction',
                'icon' => 'fa-solid fa-building',
                'cluster' => 'industrial',
                'cluster_label' => 'Industrial & Property',
                'headline' => 'Digital platforms for modern developers, brokerages, and builders.',
                'short_description' => 'Property discovery portals, project tracking workflows, CRM lead routing, and interactive site showcase platforms.',
                'image' => 'assets/images/global-locations.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-map-location-dot', 'title' => 'Interactive Property Search', 'description' => 'Map-based discovery filtered by configuration, budget, and possession.'],
                    ['icon' => 'fa-solid fa-users-gear', 'title' => 'Channel Partner Portals', 'description' => 'Broker registration, lead protection, and commission tracking.'],
                    ['icon' => 'fa-brands fa-whatsapp', 'title' => 'Automated Visit Reminders', 'description' => 'Instant brochure delivery and WhatsApp site-visit confirmations.'],
                ],
            ],
            [
                'slug' => 'manufacturing',
                'name' => 'Manufacturing',
                'icon' => 'fa-solid fa-industry',
                'cluster' => 'industrial',
                'cluster_label' => 'Industrial & Property',
                'headline' => 'Connected digital systems for precision manufacturing.',
                'short_description' => 'Connected plant operations, B2B dealer portals, ERP integrations, and digital product catalogs for manufacturers.',
                'image' => 'assets/images/it-asset-remarketing.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-diagram-project', 'title' => 'B2B Dealer Portals', 'description' => 'Tiered pricing, bulk RFQ quotes, and credit-limit visibility.'],
                    ['icon' => 'fa-solid fa-gears', 'title' => 'ERPNext & Legacy Sync', 'description' => 'Bi-directional bridges for inventory, BOMs, and dispatch notes.'],
                    ['icon' => 'fa-solid fa-qrcode', 'title' => 'Batch & Warranty Tracking', 'description' => 'QR-enabled serial verification and service ticket workflows.'],
                ],
            ],
            [
                'slug' => 'media-and-entertainment',
                'name' => 'Media & Entertainment',
                'icon' => 'fa-solid fa-film',
                'cluster' => 'commerce',
                'cluster_label' => 'Commerce & Lifestyle',
                'headline' => 'Digital publishing and streaming experiences built for scale.',
                'short_description' => 'High-traffic publishing platforms, OTT/video portals, subscription workflows, and audience growth engines.',
                'image' => 'assets/images/enterprise-clients.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-newspaper', 'title' => 'Editorial CMS Workflows', 'description' => 'Multi-author publishing, scheduled releases, and rich embeds.'],
                    ['icon' => 'fa-solid fa-ticket', 'title' => 'Subscriptions & Memberships', 'description' => 'Recurring billing, metered access rules, and member tiers.'],
                    ['icon' => 'fa-solid fa-bolt', 'title' => 'High-Traffic Edge Caching', 'description' => 'Resilient caching engineered to absorb viral traffic spikes.'],
                ],
            ],
            [
                'slug' => 'medical-and-healthcare',
                'name' => 'Medical & Healthcare',
                'icon' => 'fa-solid fa-stethoscope',
                'cluster' => 'specialized',
                'cluster_label' => 'Specialized & Regulated',
                'headline' => 'Reliable digital workflows for clinics, hospitals, and MedTech.',
                'short_description' => 'Patient appointment portals, telemedicine workflows, clinic CRMs, and compliant digital healthcare platforms.',
                'image' => 'assets/images/tech-development/mobile-app-development.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-calendar-check', 'title' => 'Doctor & Slot Scheduling', 'description' => 'Real-time specialty and multi-branch booking confirmations.'],
                    ['icon' => 'fa-solid fa-video', 'title' => 'Teleconsultation Workflows', 'description' => 'Video visit scheduling, intake forms, and care summaries.'],
                    ['icon' => 'fa-solid fa-user-shield', 'title' => 'Granular Staff Permissions', 'description' => 'Least-privilege RBAC for reception, clinicians, and billing.'],
                ],
            ],
            [
                'slug' => 'personal-beauty-care',
                'name' => 'Personal Beauty Care',
                'icon' => 'fa-solid fa-spa',
                'cluster' => 'commerce',
                'cluster_label' => 'Commerce & Lifestyle',
                'headline' => 'Digital commerce & booking experiences for beauty brands.',
                'short_description' => 'D2C beauty storefronts, salon booking platforms, loyalty subscriptions, and visual social commerce.',
                'image' => 'assets/images/customer-retrotech.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-bag-shopping', 'title' => 'D2C Beauty Storefronts', 'description' => 'Shade selectors, bundle builders, and express mobile checkout.'],
                    ['icon' => 'fa-solid fa-calendar-days', 'title' => 'Salon & Spa Booking', 'description' => 'Stylist selection, treatment durations, and branch scheduling.'],
                    ['icon' => 'fa-solid fa-wand-magic-sparkles', 'title' => 'Guided Routine Quizzes', 'description' => 'Diagnostic flows recommending personalized product kits.'],
                ],
            ],
            [
                'slug' => 'edtech-and-e-learning',
                'name' => 'EdTech & E-Learning',
                'icon' => 'fa-solid fa-graduation-cap',
                'cluster' => 'specialized',
                'cluster_label' => 'Specialized & Regulated',
                'headline' => 'Learning platforms engineered for engagement and scale.',
                'short_description' => 'Custom LMS platforms, cohort portals, assessments, live classrooms, and student enrollment funnels.',
                'image' => 'assets/images/tech-development/saas-application.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-chalkboard-user', 'title' => 'Custom LMS & Course Builder', 'description' => 'Drip schedules, modular lessons, and cohort management.'],
                    ['icon' => 'fa-solid fa-list-check', 'title' => 'Quizzes & Certifications', 'description' => 'Timed assessments and verifiable digital completion certificates.'],
                    ['icon' => 'fa-solid fa-bullhorn', 'title' => 'Admissions Funnels', 'description' => 'Course landing pages paired with WhatsApp counselor follow-ups.'],
                ],
            ],
            [
                'slug' => 'travel-and-hospitality',
                'name' => 'Travel & Hospitality',
                'icon' => 'fa-solid fa-plane',
                'cluster' => 'commerce',
                'cluster_label' => 'Commerce & Lifestyle',
                'headline' => 'Direct booking & guest experience platforms for travel brands.',
                'short_description' => 'Direct booking engines, itinerary builders, multi-currency checkout, and automated guest messaging.',
                'image' => 'assets/images/hard-drive-disposal.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-hotel', 'title' => 'Direct Reservation Engines', 'description' => 'Live date availability, room comparison, and add-on upsells.'],
                    ['icon' => 'fa-solid fa-route', 'title' => 'Custom Itinerary Builders', 'description' => 'Day-by-day tour timelines and instant PDF quote sharing.'],
                    ['icon' => 'fa-brands fa-whatsapp', 'title' => 'Guest Concierge Automation', 'description' => 'Pre-arrival check-ins, voucher delivery, and trip reminders.'],
                ],
            ],
            [
                'slug' => 'transportation-and-logistics',
                'name' => 'Transportation & Logistics',
                'icon' => 'fa-solid fa-truck',
                'cluster' => 'industrial',
                'cluster_label' => 'Industrial & Property',
                'headline' => 'Operational visibility & dispatch platforms for modern logistics.',
                'short_description' => 'Shipment tracking portals, fleet dispatch workflows, route visibility, and automated logistics notifications.',
                'image' => 'assets/images/data-center-decommissioning.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-truck-fast', 'title' => 'Shipment & AWB Portals', 'description' => 'Self-service booking, rate calculators, and live tracking links.'],
                    ['icon' => 'fa-solid fa-signature', 'title' => 'Digital Proof of Delivery', 'description' => 'Mobile e-POD photo, timestamp, and signature capture.'],
                    ['icon' => 'fa-solid fa-file-invoice-dollar', 'title' => 'Billing & Reconciliation', 'description' => 'Zone/weight rate cards, COD reconciliation, and ERP sync.'],
                ],
            ],
            [
                'slug' => 'oil-and-gas',
                'name' => 'Oil and Gas',
                'icon' => 'fa-solid fa-oil-well',
                'cluster' => 'industrial',
                'cluster_label' => 'Industrial & Property',
                'headline' => 'Dependable operational software for energy & field teams.',
                'short_description' => 'Asset integrity portals, field inspection workflows, compliance reporting, and enterprise data platforms.',
                'image' => 'assets/images/data-center-new.jpg',
                'highlights' => [
                    ['icon' => 'fa-solid fa-shield-halved', 'title' => 'HSE & Compliance Portals', 'description' => 'Permit-to-work checklists, incident logs, and audit exports.'],
                    ['icon' => 'fa-solid fa-screwdriver-wrench', 'title' => 'Asset Maintenance Tracking', 'description' => 'Service intervals, calibration alerts, and lifecycle histories.'],
                    ['icon' => 'fa-solid fa-lock', 'title' => 'Role-Based Access Control', 'description' => 'Site-isolated permissions with immutable activity logs.'],
                ],
            ],
            [
                'slug' => 'finance-and-insurance',
                'name' => 'Finance & Insurance',
                'icon' => 'fa-solid fa-hand-holding-dollar',
                'cluster' => 'specialized',
                'cluster_label' => 'Specialized & Regulated',
                'headline' => 'Trust-first digital platforms for finance & insurance teams.',
                'short_description' => 'Digital onboarding portals, policy & loan workflows, KYC integrations, and trust-first FinTech marketing.',
                'image' => 'assets/images/enterprise.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-calculator', 'title' => 'Interactive Quote & EMI Tools', 'description' => 'Instant premium calculators and eligibility comparison tables.'],
                    ['icon' => 'fa-solid fa-id-card', 'title' => 'Digital KYC & Onboarding', 'description' => 'Save-and-resume document upload and verification API hooks.'],
                    ['icon' => 'fa-solid fa-file-shield', 'title' => 'Policy & Claim Portals', 'description' => 'Self-service policy downloads and renewal notifications.'],
                ],
            ],
            [
                'slug' => 'other-industries',
                'name' => 'Other Industries',
                'icon' => 'fa-solid fa-layer-group',
                'cluster' => 'specialized',
                'cluster_label' => 'Specialized & Regulated',
                'headline' => 'Custom software & growth engines shaped around your niche.',
                'short_description' => 'Bespoke web applications, SaaS platforms, API integrations, and tailored digital growth programs for specialized sectors.',
                'image' => 'assets/images/tech-development/api-development.webp',
                'highlights' => [
                    ['icon' => 'fa-solid fa-code', 'title' => 'Custom Web Applications', 'description' => 'Purpose-built portals, dashboards, and internal tools.'],
                    ['icon' => 'fa-solid fa-cloud', 'title' => 'SaaS & Multi-Tenant Systems', 'description' => 'Subscription billing, tenant isolation, and onboarding flows.'],
                    ['icon' => 'fa-solid fa-plug', 'title' => 'API & System Integrations', 'description' => 'Connect CRMs, ERPs, payment gateways, and WhatsApp bots.'],
                ],
            ],
        ];
    }

    private function capabilityLayers(): array
    {
        return [
            [
                'layer' => '01 / Experience Layer',
                'title' => 'Customer & Partner Portals',
                'description' => 'Fast storefronts, booking engines, dealer portals, and mobile apps tailored to how your buyers transact.',
                'sectors' => 'Ecommerce, Real Estate, Beauty, Travel, EdTech',
                'service_label' => 'Web & Mobile Development',
                'service_url' => route('webpages.show', ['section' => 'services', 'slug' => 'web-development']),
            ],
            [
                'layer' => '02 / Operations Layer',
                'title' => 'ERP, CRM & Field Workflows',
                'description' => 'Role-governed back-office tools, ERPNext & Salesforce sync, inspection logs, and multi-site reporting.',
                'sectors' => 'Manufacturing, Logistics, Oil & Gas, Healthcare',
                'service_label' => 'Salesforce & ERPNext',
                'service_url' => route('webpages.show', ['section' => 'services', 'slug' => 'salesforce-erpnext-services']),
            ],
            [
                'layer' => '03 / Automation Layer',
                'title' => 'WhatsApp & API Pipelines',
                'description' => 'Instant enquiry routing, appointment reminders, e-POD alerts, and automated webhook data bridges.',
                'sectors' => 'Real Estate, Healthcare, Logistics, Finance',
                'service_label' => 'WhatsApp & API Integration',
                'service_url' => route('webpages.show', ['section' => 'services', 'slug' => 'whatsapp-integration']),
            ],
            [
                'layer' => '04 / Acquisition Layer',
                'title' => 'Technical SEO & Demand Funnels',
                'description' => 'Sector-specific search architecture, schema markup, paid creative testing, and conversion attribution.',
                'sectors' => 'All 12 Industry Verticals',
                'service_label' => 'SEO & Growth Services',
                'service_url' => route('services.seo'),
            ],
        ];
    }
}
