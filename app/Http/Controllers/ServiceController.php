<?php

namespace App\Http\Controllers;

use App\Models\Industry;
use App\Models\Service;

class ServiceController extends Controller
{
    public function index()
    {
        $dbServices = Service::where('page_section', 'services')
            ->get()
            ->keyBy('slug');

        $studios = collect($this->studioCatalog())->map(function (array $studio) use ($dbServices) {
            $items = collect($studio['items'])->map(function (array $item) use ($dbServices) {
                $dbRecord = $dbServices->get($item['slug']);
                $url = $item['slug'] === 'seo-services'
                    ? route('services.seo')
                    : route('webpages.show', ['section' => 'services', 'slug' => $item['slug']]);

                return array_merge($item, [
                    'title' => $dbRecord ? $dbRecord->display_name : $item['title'],
                    'summary' => $item['summary'],
                    'meta_description' => $dbRecord?->meta_description ?: $item['summary'],
                    'url' => $url,
                ]);
            })->values()->all();

            return array_merge($studio, [
                'items' => $items,
                'lead' => $items[0] ?? null,
                'ledger' => array_slice($items, 1),
            ]);
        })->values()->all();

        $industries = Industry::published()
            ->ordered()
            ->limit(12)
            ->get(['name', 'slug', 'icon']);

        if ($industries->isEmpty()) {
            $industries = collect($this->fallbackIndustries())->map(fn (array $row) => (object) $row);
        }

        $scenarios = $this->engagementScenarios($studios);
        $pipelineSteps = $this->pipelineSteps();

        return view('services.index', compact('studios', 'industries', 'scenarios', 'pipelineSteps'));
    }

    public function show(string $section, string $slug)
    {
        $service = Service::with(['sections' => fn ($query) => $query
            ->where('is_active', true)
            ->forPageLayout($section)
            ->orderBy('sort_order')->orderBy('id')])
            ->where('page_section', $section)
            ->where('slug', $slug)
            ->firstOrFail();

        $layout = config(
            'page_layouts.' . $service->page_section . '.pages.' . $service->slug . '.show',
            config('page_layouts.' . $service->page_section . '.show', 'services.layouts.service-default-layout')
        );

        return view($layout, compact('service'));
    }

    private function studioCatalog(): array
    {
        return [
            [
                'key' => 'tech',
                'number' => '01',
                'title' => 'Tech Development Studio',
                'kicker' => 'Engineering & Platforms',
                'description' => 'Resilient web architectures, native mobile applications, multi-tenant SaaS systems, API backbones, and automated WhatsApp & ERP workflows.',
                'lead_image' => 'assets/images/tech-development/web-development.jpg',
                'lead_badge' => 'Full-Stack & Cloud Architecture',
                'items' => [
                    [
                        'slug' => 'web-development',
                        'title' => 'Web Development',
                        'icon' => 'fa-solid fa-code',
                        'eyebrow' => 'Lead Engineering Practice',
                        'summary' => 'High-speed marketing sites, enterprise portals, and dynamic web applications engineered for Core Web Vitals, accessibility, and clean CMS control.',
                        'deliverables' => ['Laravel & React Architecture', 'Core Web Vitals < 1s', 'Headless & Custom CMS', 'Conversion UX'],
                        'outcome' => 'Sub-second first paint & maintainable modular components',
                    ],
                    [
                        'slug' => 'mobile-app-development',
                        'title' => 'Mobile App Development',
                        'icon' => 'fa-solid fa-mobile-screen-button',
                        'eyebrow' => 'iOS & Android',
                        'summary' => 'Cross-platform and native mobile experiences built with Flutter and React Native for smooth offline sync and biometric security.',
                        'deliverables' => ['Flutter & React Native', 'App Store Release', 'Offline Sync'],
                        'outcome' => '60/120Hz mobile performance',
                    ],
                    [
                        'slug' => 'custom-application',
                        'title' => 'Custom Application',
                        'icon' => 'fa-solid fa-gears',
                        'eyebrow' => 'Bespoke Systems',
                        'summary' => 'Internal portals, role-based dashboards, and custom operational software shaped around your exact business logic.',
                        'deliverables' => ['Workflow Automation', 'RBAC & Audit Logs', 'Legacy Modernization'],
                        'outcome' => 'Eliminate manual spreadsheets',
                    ],
                    [
                        'slug' => 'salesforce-erpnext-services',
                        'title' => 'Salesforce & ERPNext Services',
                        'icon' => 'fa-solid fa-diagram-project',
                        'eyebrow' => 'CRM & ERP',
                        'summary' => 'Implementation, custom modules, data migration, and bi-directional sync across Salesforce CRM and ERPNext operations.',
                        'deliverables' => ['Custom Modules', 'Pipeline Automation', 'Data Migration'],
                        'outcome' => 'Single source of truth',
                    ],
                    [
                        'slug' => 'saas-application',
                        'title' => 'SaaS Application',
                        'icon' => 'fa-solid fa-cloud',
                        'eyebrow' => 'Multi-Tenant Cloud',
                        'summary' => 'Multi-tenant SaaS products with tenant isolation, subscription billing, usage metering, and elastic cloud deployment.',
                        'deliverables' => ['Tenant Isolation', 'Stripe / Razorpay Billing', 'AWS Scaling'],
                        'outcome' => 'Built for recurring ARR',
                    ],
                    [
                        'slug' => 'api-development',
                        'title' => 'API Development',
                        'icon' => 'fa-solid fa-plug',
                        'eyebrow' => 'Integrations',
                        'summary' => 'Secure REST and GraphQL APIs, webhook pipelines, and payment/shipping/ERP connectors with OpenAPI documentation.',
                        'deliverables' => ['REST & GraphQL', 'OAuth2 & Webhooks', 'Rate Limiting'],
                        'outcome' => '99.95% integration uptime',
                    ],
                    [
                        'slug' => 'software-development',
                        'title' => 'Software Development',
                        'icon' => 'fa-solid fa-laptop-code',
                        'eyebrow' => 'End-to-End Delivery',
                        'summary' => 'Dedicated product engineering teams taking complex software from technical discovery and QA to long-term SLA maintenance.',
                        'deliverables' => ['System Architecture', 'Automated QA', '100% IP Handover'],
                        'outcome' => 'Predictable sprint velocity',
                    ],
                    [
                        'slug' => 'whatsapp-integration',
                        'title' => 'WhatsApp Integration',
                        'icon' => 'fa-brands fa-whatsapp',
                        'eyebrow' => 'Meta Cloud API',
                        'summary' => 'Official WhatsApp Business Cloud API bots, CRM-triggered notifications, lead qualification flows, and broadcast automation.',
                        'deliverables' => ['Meta Cloud API', 'Automated Flows', 'CRM Webhooks'],
                        'outcome' => '24/7 instant lead capture',
                    ],
                ],
            ],
            [
                'key' => 'marketing',
                'number' => '02',
                'title' => 'Digital Marketing Studio',
                'kicker' => 'Demand & Revenue Growth',
                'description' => 'Full-funnel acquisition and retention systems uniting technical SEO, paid media testing, social brand authority, email lifecycle automation, and reputation trust.',
                'lead_image' => 'assets/images/tech-development/business-growth.jpg',
                'lead_badge' => 'Technical SEO & Organic Pipeline',
                'items' => [
                    [
                        'slug' => 'seo-services',
                        'title' => 'Search Engine Optimization',
                        'icon' => 'fa-solid fa-magnifying-glass-chart',
                        'eyebrow' => 'Lead Growth Practice',
                        'summary' => 'Technical site health, search-intent architecture, schema markup, and authoritative content built to compound qualified organic pipeline.',
                        'deliverables' => ['Technical Crawl & Schema', 'Search Intent Mapping', 'On-Page & Authority Links', 'GA4 Attribution'],
                        'outcome' => 'Compounding non-paid acquisition & higher-intent leads',
                    ],
                    [
                        'slug' => 'social-media-marketing',
                        'title' => 'Social Media Marketing',
                        'icon' => 'fa-brands fa-square-facebook',
                        'eyebrow' => 'Brand & Community',
                        'summary' => 'Platform-native calendars, creative direction, and community engagement across LinkedIn, Instagram, and Meta channels.',
                        'deliverables' => ['Content Calendars', 'Creative Systems', 'Audience Growth'],
                        'outcome' => 'Consistent brand recall',
                    ],
                    [
                        'slug' => 'paid-marketing',
                        'title' => 'Paid Marketing',
                        'icon' => 'fa-solid fa-sack-dollar',
                        'eyebrow' => 'Google, Meta & LinkedIn',
                        'summary' => 'Disciplined performance campaigns with structured creative testing, landing page alignment, and weekly ROAS reporting.',
                        'deliverables' => ['Search & Social Ads', 'A/B Creative Matrix', 'Conversion Tracking'],
                        'outcome' => 'Lower cost per SQL',
                    ],
                    [
                        'slug' => 'email-marketing',
                        'title' => 'Email Marketing',
                        'icon' => 'fa-regular fa-envelope',
                        'eyebrow' => 'Lifecycle Retention',
                        'summary' => 'Automated onboarding sequences, behavioral segmentation, and high-deliverability campaigns that turn leads into repeat buyers.',
                        'deliverables' => ['Drip Automation', 'List Segmentation', 'Deliverability Setup'],
                        'outcome' => 'Higher repeat revenue',
                    ],
                    [
                        'slug' => 'video-marketing',
                        'title' => 'Video Marketing',
                        'icon' => 'fa-solid fa-video',
                        'eyebrow' => 'Visual Storytelling',
                        'summary' => 'Short-form social reels, product explainers, and YouTube distribution frameworks built to hold attention and drive action.',
                        'deliverables' => ['Explainer Scripting', 'Short-Form Reels', 'YouTube SEO'],
                        'outcome' => 'Faster product trust',
                    ],
                    [
                        'slug' => 'content-marketing',
                        'title' => 'Content Marketing',
                        'icon' => 'fa-regular fa-file-lines',
                        'eyebrow' => 'Editorial Authority',
                        'summary' => 'Research-backed articles, landing copy, comparison guides, and thought leadership engineered to rank and convert.',
                        'deliverables' => ['Topic Clusters', 'Conversion Copy', 'Case Studies'],
                        'outcome' => 'Authority across funnel',
                    ],
                    [
                        'slug' => 'orm-services',
                        'title' => 'ORM Services',
                        'icon' => 'fa-solid fa-thumbs-up',
                        'eyebrow' => 'Brand Trust',
                        'summary' => 'Proactive online reputation management, review generation workflows, and brand SERP monitoring across search and directories.',
                        'deliverables' => ['Review Workflows', 'SERP Monitoring', 'Sentiment Tracking'],
                        'outcome' => 'Protected brand equity',
                    ],
                ],
            ],
        ];
    }

    private function engagementScenarios(array $studios): array
    {
        $bySlug = collect($studios)
            ->flatMap(fn (array $studio) => $studio['items'])
            ->keyBy('slug');

        $pick = fn (array $slugs) => collect($slugs)
            ->map(fn (string $slug) => $bySlug->get($slug))
            ->filter()
            ->values()
            ->all();

        return [
            [
                'id' => 'launch',
                'tab' => '01. Launch or Replatform',
                'eyebrow' => 'Product & Platform Build',
                'headline' => 'Go from concept or legacy site to a fast, scalable digital product.',
                'description' => 'Ideal for teams launching a new SaaS product, rebuilding a slow web platform, or unifying web and mobile customer touchpoints without technical debt.',
                'timeline' => '4 – 10 Weeks Typical Sprint Window',
                'outcome' => 'Production-ready platform with 100% source IP handover and automated CI/CD.',
                'checklist' => [
                    'Technical architecture & database blueprint',
                    'Responsive web + native/cross-platform mobile UI',
                    'Core Web Vitals optimization & clean SEO foundation',
                    'Post-launch monitoring and SLA support',
                ],
                'stack' => $pick(['web-development', 'mobile-app-development', 'saas-application', 'software-development']),
            ],
            [
                'id' => 'growth',
                'tab' => '02. Scale Inbound & Paid Demand',
                'eyebrow' => 'Acquisition & Conversion Engine',
                'headline' => 'Build predictable pipeline through technical search, paid media, and content.',
                'description' => 'Designed for growth teams needing measurable lead flow—pairing high-intent SEO foundations with disciplined paid acquisition and reputation trust.',
                'timeline' => '30-Day Quick Wins + 90-Day Compounding Lift',
                'outcome' => 'Lower cost per qualified lead and transparent multi-channel attribution.',
                'checklist' => [
                    'Technical crawl audit, schema & search intent clustering',
                    'Google, Meta & LinkedIn creative testing matrix',
                    'Conversion-focused editorial & video assets',
                    'Brand review protection and SERP authority',
                ],
                'stack' => $pick(['seo-services', 'paid-marketing', 'content-marketing', 'social-media-marketing', 'orm-services']),
            ],
            [
                'id' => 'automate',
                'tab' => '03. Automate Ops & Retention',
                'eyebrow' => 'Connected Workflows & CRM',
                'headline' => 'Eliminate manual handoffs between WhatsApp, CRM, ERP, and lifecycle email.',
                'description' => 'Built for operations-heavy businesses ready to connect customer conversations, inventory, billing, and follow-ups into one automated pipeline.',
                'timeline' => '3 – 6 Weeks Integration Rollout',
                'outcome' => 'Instant lead response times, zero manual CSV syncs, and higher retention.',
                'checklist' => [
                    'Official Meta WhatsApp Business API lead & order bots',
                    'Salesforce & ERPNext customization and data sync',
                    'Resilient REST/GraphQL webhook connectors',
                    'Segmented email retention & re-engagement flows',
                ],
                'stack' => $pick(['whatsapp-integration', 'salesforce-erpnext-services', 'api-development', 'custom-application', 'email-marketing']),
            ],
        ];
    }

    private function pipelineSteps(): array
    {
        return [
            [
                'step' => '01',
                'title' => 'Discovery & Audit',
                'artifact' => 'Diagnostic Brief',
                'description' => 'We review your current stack, analytics, bottlenecks, and commercial goals in a focused 30-minute architecture or growth audit.',
            ],
            [
                'step' => '02',
                'title' => 'Blueprint & Scope',
                'artifact' => 'Fixed Milestone Plan',
                'description' => 'You receive a transparent roadmap detailing deliverables, system architecture, channel KPIs, timeline, and team ownership before a line is shipped.',
            ],
            [
                'step' => '03',
                'title' => 'Sprint Execution',
                'artifact' => 'Weekly Staging Demos',
                'description' => 'Engineers and growth specialists ship in structured weekly sprints with staging previews, QA checks, and live performance dashboards.',
            ],
            [
                'step' => '04',
                'title' => 'Launch & Scale',
                'artifact' => '100% IP & SLA',
                'description' => 'Clean production rollout with full repository ownership, team documentation, ongoing optimization, and proactive uptime monitoring.',
            ],
        ];
    }

    private function fallbackIndustries(): array
    {
        return [
            ['name' => 'Ecommerce & Multivendor', 'slug' => 'ecommerce-multivendor', 'icon' => 'fa-solid fa-cart-shopping'],
            ['name' => 'Real Estate & Construction', 'slug' => 'real-estate-and-construction', 'icon' => 'fa-solid fa-building'],
            ['name' => 'Manufacturing', 'slug' => 'manufacturing', 'icon' => 'fa-solid fa-industry'],
            ['name' => 'Media & Entertainment', 'slug' => 'media-and-entertainment', 'icon' => 'fa-solid fa-film'],
            ['name' => 'Medical & Healthcare', 'slug' => 'medical-and-healthcare', 'icon' => 'fa-solid fa-stethoscope'],
            ['name' => 'Personal Beauty Care', 'slug' => 'personal-beauty-care', 'icon' => 'fa-solid fa-spa'],
            ['name' => 'EdTech & E-Learning', 'slug' => 'edtech-and-e-learning', 'icon' => 'fa-solid fa-graduation-cap'],
            ['name' => 'Travel & Hospitality', 'slug' => 'travel-and-hospitality', 'icon' => 'fa-solid fa-plane'],
            ['name' => 'Transportation & Logistics', 'slug' => 'transportation-and-logistics', 'icon' => 'fa-solid fa-truck'],
            ['name' => 'Oil and Gas', 'slug' => 'oil-and-gas', 'icon' => 'fa-solid fa-oil-well'],
            ['name' => 'Finance & Insurance', 'slug' => 'finance-and-insurance', 'icon' => 'fa-solid fa-hand-holding-dollar'],
            ['name' => 'Other Industries', 'slug' => 'other-industries', 'icon' => 'fa-solid fa-layer-group'],
        ];
    }
}
