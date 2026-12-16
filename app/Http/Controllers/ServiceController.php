<?php

namespace App\Http\Controllers;

use App\Models\Industry;
use App\Models\Service;

class ServiceController extends Controller
{
    public function index()
    {
        $dbServices = Service::where('page_section', 'services')
            ->get(['slug', 'meta_description'])
            ->keyBy('slug');

        $studios = collect(config('service_catalog'))->map(function (array $studio) use ($dbServices) {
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
        // A numeric ID in the URL is never a canonical URL. If it resolves to a
        // real page, permanently redirect to the descriptive slug instead of
        // serving duplicate content at /services/1, /services/2, ...
        if (ctype_digit($slug)) {
            $page = Service::where('page_section', $section)->find((int) $slug);

            if ($page) {
                return redirect()->route('webpages.show', [
                    'section' => $page->page_section,
                    'slug' => $page->slug,
                ], 301);
            }
        }

        $service = Service::with(['sections' => fn ($query) => $query
            ->where('is_active', true)
            ->forPageLayout($section)
            ->orderBy('view_order')->orderBy('id')])
            ->where('page_section', $section)
            ->where('slug', $slug)
            ->firstOrFail();

        $layout = config(
            'page_layouts.' . $service->page_section . '.pages.' . $service->slug . '.show',
            config('page_layouts.' . $service->page_section . '.show', 'services.layouts.service-default-layout')
        );

        return view($layout, compact('service'));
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
