<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Support\SitemapCache;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Explicit content replacement; intentionally NOT called by DatabaseSeeder.
 * Backs up existing records, then creates 3 Home articles and 5 FAQs per page.
 */
class ResetPageDemoContentSeeder extends Seeder
{
    public function run(): void
    {
        $result = DB::transaction(function (): array {
            DB::table('content_order_locks')->orderBy('content_type')->lockForUpdate()->get();

            $backupPath = 'content-backups/'.now()->format('Ymd_His').'_'.Str::uuid().'.json';
            $backup = [
                'database' => DB::connection()->getDatabaseName(),
                'created_at' => now()->toIso8601String(),
                'blog_posts' => DB::table('blog_posts')->orderBy('id')->get(),
                'faqs' => DB::table('faqs')->orderBy('id')->get(),
                'slugs' => DB::table('slugs')->orderBy('id')->get(),
            ];
            if (! Storage::disk('local')->put($backupPath, json_encode($backup, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR))) {
                throw new RuntimeException('Content backup failed; existing records were not deleted.');
            }

            $pages = $this->pages();
            $protectedSlugs = array_unique(array_merge(
                array_keys($pages),
                Service::pluck('slug')->all(),
                Industry::pluck('slug')->all()
            ));

            // Full content reset: do not leave soft-deleted FAQs or reset table IDs.
            // Uploaded files are retained, and all page/section records are untouched.
            DB::table('faqs')->delete();
            DB::table('blog_posts')->delete();
            DB::table('slugs')->whereIn('category', ['article', 'faq'])
                ->whereNotIn('slug', $protectedSlugs)->delete();

            foreach ($this->articles() as $index => $article) {
                $post = BlogPost::create([
                    'title' => $article['title'],
                    'slug' => $article['slug'],
                    'render_page_slug' => 'home',
                    'view_order' => $index + 1,
                    'excerpt' => $article['excerpt'],
                    'content_blocks' => [['type' => 'html', 'content' => $article['html']]],
                    'image_path' => $article['image'],
                    'author_name' => 'Retrotech Digital Editorial Team',
                    'author_designation' => 'Technology & Digital Growth',
                    'category' => $article['category'],
                    'tags' => $article['tags'],
                    'meta_title' => $article['title'],
                    'meta_description' => $article['excerpt'],
                    'robots_meta' => 'index, follow',
                    'is_published' => true,
                    'post_status' => 'published',
                    'published_at' => now()->subDays($index),
                    'comment_status' => false,
                    'reading_time' => max(1, (int) ceil(str_word_count(strip_tags($article['html'])) / 200)),
                ]);
                $pages[$post->slug] = [
                    'name' => $post->title,
                    'items' => $article['faqs'],
                    'post_id' => $post->id,
                ];
            }

            foreach ($pages as $slug => $page) {
                foreach ($page['items'] as $index => [$question, $answer]) {
                    Faq::create([
                        'question' => $question,
                        'answer' => $answer,
                        'category' => Str::substr($page['name'], 0, 100),
                        'render_page_slug' => $slug,
                        'view_order' => $index + 1,
                        'order' => $index + 1,
                        'is_published' => true,
                        'is_featured' => $index === 0,
                        'model_type' => isset($page['post_id']) ? 'blog' : null,
                        'model_id' => $page['post_id'] ?? null,
                    ]);
                }
            }

            return ['backup' => $backupPath, 'pages' => count($pages), 'faqs' => count($pages) * 5];
        });

        SitemapCache::flush();
        $this->command?->info('Created 3 published Home articles and '.$result['faqs'].' FAQs across '.$result['pages'].' public pages.');
        $this->command?->info('Previous content backup: '.Storage::disk('local')->path($result['backup']));
    }

    private function pages(): array
    {
        $pages = $this->staticPages();
        $catalog = collect(config('service_catalog', []))->pluck('items')->collapse()->keyBy('slug');

        foreach (Service::orderBy('id')->get() as $service) {
            $name = $catalog->get($service->slug)['title'] ?? $service->display_name;
            $pages[$service->slug] = ['name' => $name, 'items' => $this->serviceFaqs($service, $name)];
        }
        foreach (Industry::published()->orderBy('id')->get() as $industry) {
            $pages[$industry->slug] = ['name' => $industry->name, 'items' => $this->industryFaqs($industry)];
        }

        return $pages;
    }

    private function staticPages(): array
    {
        return [
            'home' => ['name' => 'Retrotech Digital', 'items' => [
                ['What can Retrotech Digital help my business build?', 'Our website brings together web and mobile development, custom business software, API integrations, and digital marketing. Start with the workflow or growth challenge you want to solve, then choose the relevant service area.'],
                ['Can website development and digital marketing be planned together?', 'Yes. Plan the website structure, search intent, landing pages, enquiry forms, and conversion tracking as one customer journey. This helps keep development decisions aligned with how visitors discover and contact your business.'],
                ['What information should I share when starting a project?', 'Describe your business, intended users, current tools, desired features, target launch date, and an indicative budget. For an existing website or application, include its public URL and the main issues you want to improve.'],
                ['How do I choose between a standard website and custom software?', 'A standard website suits publishing information and collecting enquiries. Custom software is more appropriate when users need accounts, approvals, integrations, reporting, or other workflows that cannot be handled well by a basic site.'],
                ['Where can I discuss my project with your team?', 'Use the Contact page to describe your requirements. You can also review the Services and Industries pages first to identify the capabilities and business context most relevant to your enquiry.'],
            ]],
            'about-us' => ['name' => 'About Retrotech Digital', 'items' => [
                ['What does the About page explain about Retrotech Digital?', 'It introduces the business and its approach to software development and digital growth. Use it alongside the service pages to understand the kinds of technical and marketing problems the team discusses with clients.'],
                ['How are business requirements translated into a project plan?', 'A useful discovery process identifies the users, business goals, existing systems, and constraints first. These findings can then be turned into a prioritized feature list, delivery milestones, and review criteria.'],
                ['Why does collaboration matter during development?', 'Regular feedback helps identify misunderstood workflows and missing content before they become expensive changes. Nominate a project owner who can review demonstrations, gather stakeholder feedback, and approve agreed milestones.'],
                ['Can you work with an existing internal technology team?', 'An engagement can be scoped around collaboration with internal developers, designers, or marketing teams. Responsibilities, repository access, review practices, and handover expectations should be agreed before work begins.'],
                ['How can I check whether your approach suits our organization?', 'Review the relevant service and industry pages, then share a concrete use case through Contact. Ask about the proposed delivery process, responsibilities, and evidence relevant to your requirements rather than relying only on general descriptions.'],
            ]],
            'careers' => ['name' => 'Careers', 'items' => [
                ['Where can I find current career opportunities?', 'Check this Careers page for any advertised openings. If no role is listed, contact the team to ask about current opportunities rather than assuming a vacancy is available.'],
                ['What should I include in a technical application?', 'Include a concise CV, the role you are interested in, and links to relevant projects or repositories you are allowed to share. Explain your own contribution, the technologies used, and the problem each project solved.'],
                ['Can designers and digital marketers also enquire about roles?', 'Candidates can share a portfolio relevant to design, content, search, or campaign work when enquiring about suitable opportunities. Availability and role requirements need to be confirmed with the team.'],
                ['How should I present confidential client work in a portfolio?', 'Do not share private code, credentials, customer data, or restricted documents. Use approved screenshots, anonymized descriptions, or a public demonstration that respects your previous contractual obligations.'],
                ['How can I prepare for a project-focused interview?', 'Be ready to discuss a real problem, your decisions, trade-offs, testing approach, and lessons learned. For marketing roles, explain the campaign objective, measurement method, and your specific contribution without inventing performance figures.'],
            ]],
            'faqs' => ['name' => 'Frequently Asked Questions', 'items' => [
                ['How is the FAQ library organized?', 'The FAQs page collects its own published help topics. Individual service and industry pages can show more specialized questions, so visit the page closest to your requirement for detailed guidance.'],
                ['Where should I look for questions about a particular service?', 'Open the relevant service page, such as Web Development, SEO, or API Development. Its FAQ section focuses on the preparation, delivery, integrations, and success measures for that service.'],
                ['Do FAQ answers replace a project proposal?', 'No. FAQ answers provide general guidance. Deliverables, responsibilities, acceptance criteria, prices, and timelines should be confirmed in a proposal or agreement specific to your project.'],
                ['What should I do if my question is not covered here?', 'Send the question through the Contact page with enough context to identify the business process or technical issue. Avoid including passwords, secret keys, or sensitive customer information.'],
                ['How can I get an accurate estimate after reading the FAQs?', 'Prepare a short brief with your objectives, users, important features, integrations, and constraints. The team can use this to discuss assumptions and identify any discovery work needed before an estimate is reliable.'],
            ]],
            'blog' => ['name' => 'Retrotech Journal', 'items' => [
                ['What topics does the Retrotech Journal cover?', 'The journal provides practical educational articles about business websites, custom software, integrations, and digital marketing. It is intended to help readers frame useful questions before starting a project.'],
                ['Who are the articles written for?', 'The articles are aimed at business owners, project stakeholders, and technology or marketing teams planning improvements. Technical terms are explained through business decisions rather than assumed to be familiar to every reader.'],
                ['Should I treat an article as a specification for my project?', 'No. An article introduces ideas and checklists, but your systems, users, budget, and operating constraints may require a different implementation. Confirm the details through a project-specific discovery process.'],
                ['Where can I find the newest sample articles?', 'The Home page currently highlights three sample articles about website planning, custom software delivery, and coordinated digital marketing. Open an article to read its full content and topic-specific questions.'],
                ['How can I discuss something mentioned in an article?', 'Use the Contact page and include the article title or URL along with your question. Describe the part you want to apply to your business so the discussion can focus on a concrete requirement.'],
            ]],
            'contact' => ['name' => 'Contact', 'items' => [
                ['What should I include in my project enquiry?', 'Share your name, business contact details, the service you need, and a short description of the problem. A public website URL, intended users, approximate scope, and preferred timeline help the team understand the request.'],
                ['Can I enquire before I have a complete specification?', 'Yes. Explain your business objective and what is unclear. An initial discussion can help identify the questions, stakeholders, or discovery tasks needed before a detailed specification can be prepared.'],
                ['Should I send passwords or customer records through the contact form?', 'No. Do not submit passwords, API secrets, payment information, or sensitive personal records. If a project later requires access, agree a suitable secure access and data-sharing process first.'],
                ['Can I ask about more than one service in the same message?', 'Yes. Describe how the services relate, such as a new website with SEO or a customer portal with CRM integration. This helps the team discuss the overall workflow instead of treating connected needs as isolated tasks.'],
                ['What happens after I submit an enquiry?', 'The message provides a starting point for reviewing your requirements and deciding on next steps. A quotation, delivery date, or contractual commitment is not created simply by submitting the form.'],
            ]],
            'privacy-policy' => ['name' => 'Privacy Policy', 'items' => [
                ['Is the current privacy policy a finalized legal document?', 'The page identifies its text as sample website copy. It should be reviewed and adapted to the organization, its actual data practices, and applicable legal requirements before being treated as a finalized policy.'],
                ['What personal information should I avoid sending in an enquiry?', 'Only provide information necessary to discuss the project. Avoid passwords, API secrets, payment data, private health information, and unnecessary records about your own customers or employees.'],
                ['Does this sample page specify an exact retention period?', 'No fixed retention period should be assumed from general sample wording. Ask the organization to confirm the retention approach applicable to the enquiry or project and document it in the appropriate policy or agreement.'],
                ['Where should analytics and cookie practices be explained?', 'The final privacy and cookie information should reflect the tools actually used on the site. Any required choices or consent controls need to be assessed against the relevant locations and implementation.'],
                ['How can I raise a privacy-related question?', 'Use the contact details on the Contact page and explain the request without exposing unnecessary sensitive data. Identity verification or additional context may be needed before an organization can respond to a particular data request.'],
            ]],
            'terms-and-conditions' => ['name' => 'Terms and Conditions', 'items' => [
                ['Are the current website terms ready to replace a signed project agreement?', 'No. The page describes its wording as sample copy, and general website terms do not replace a project-specific agreement. The final terms should be reviewed for the organization and relevant jurisdictions.'],
                ['Does submitting a contact form create a service contract?', 'No. An enquiry starts a discussion. Scope, fees, delivery milestones, responsibilities, and acceptance criteria should be confirmed through the appropriate proposal or agreement before work is committed.'],
                ['Where should ownership and licensing of project work be documented?', 'Ownership, licensing, third-party components, and handover responsibilities should be addressed in the project agreement. Do not infer those details solely from general marketing copy or sample website terms.'],
                ['Can I reuse text or imagery from this website in my own materials?', 'Do not assume that viewing content grants permission to copy or republish it. Check the applicable permissions and any third-party licenses, and request authorization where necessary.'],
                ['What should be clarified before agreeing to a project?', 'Confirm the deliverables, exclusions, dependencies, payment terms, change process, support arrangements, and handling of project data. Legal and compliance questions should be reviewed by the appropriate advisers.'],
            ]],
            'services' => ['name' => 'Our Services', 'items' => [
                ['Which services are available from this overview?', 'The service catalog covers digital marketing and technology delivery, including search, content, paid campaigns, web and mobile applications, custom software, business-system integrations, and APIs.'],
                ['How can I choose the right starting service?', 'Begin with the business outcome. A visibility problem may call for search or campaign planning, while manual work or disconnected systems may point toward custom software, CRM, or API integration.'],
                ['Can several services be combined into one roadmap?', 'Connected services can be scoped together when they support the same journey. For example, website development, landing-page content, analytics, and campaign planning can share milestones and success criteria.'],
                ['What should I compare when reviewing service proposals?', 'Compare deliverables, assumptions, dependencies, acceptance criteria, reporting, support, and ownership arrangements rather than only the headline price. Check how changes and third-party costs will be handled.'],
                ['Where can I find delivery details for a specific capability?', 'Open a service detail page for its focused description and FAQs. Bring the workflow, integrations, and constraints relevant to your organization to a follow-up conversation.'],
            ]],
            'who-we-serve' => ['name' => 'Industries We Serve', 'items' => [
                ['Which industries are represented in this directory?', 'The directory includes ecommerce, real estate, manufacturing, media, healthcare, beauty, education, travel, logistics, energy, finance, and other business sectors. Each detail page focuses on that sector’s workflows.'],
                ['Why should software planning consider industry context?', 'Different sectors use different approval paths, records, integrations, and reporting practices. Understanding the operating context helps turn a generic feature list into a system that fits the people using it.'],
                ['Can one solution support a business working across several industries?', 'A discovery process can identify shared capabilities and sector-specific rules. The resulting system may use common identity, reporting, or integration services while separating workflows where requirements differ.'],
                ['What if my sector is not listed?', 'Review Other Industries and share your own processes, users, and constraints through Contact. A missing directory label does not replace the need to assess whether a particular engagement is suitable.'],
                ['How should I prepare for an industry-focused discovery session?', 'Bring examples of your current workflow, the systems involved, important data fields, user roles, and the main exceptions or bottlenecks. Involve stakeholders who can explain day-to-day operations.'],
            ]],
        ];
    }

    private function serviceFaqs(Service $service, string $name): array
    {
        $profiles = [
            'seo-services' => [
                'Technical crawling, search-intent research, page structure, metadata, internal linking, and a prioritized content plan.',
                'Your public domain, target markets, service priorities, existing analytics access, and any previous migration or indexing issues.',
                'Search Console, analytics, your CMS, and lead reporting can be connected using agreed access and tracking rules.',
                'Review qualified organic enquiries, index coverage, relevant landing-page traffic, and agreed search visibility indicators rather than rankings alone.',
                'Begin with a technical and content audit, then prioritize fixes by business relevance and implementation effort.',
            ],
            'social-media-marketing' => [
                'Audience definition, channel selection, content calendars, creative guidelines, publishing workflows, and community-response planning.',
                'Brand assets, audience personas, product or service priorities, existing channel access, and examples of content your team can approve.',
                'Social accounts can connect with approved scheduling tools, website analytics, and CRM attribution where the platforms support it.',
                'Track relevant engagement, qualified website visits, enquiry quality, and content consistency instead of using follower counts as the only goal.',
                'Start with a channel and audience review, then agree a content calendar and approval workflow.',
            ],
            'video-marketing' => [
                'Video briefs, storyboards, scripts, editing plans, distribution formats, captions, and calls to action suited to each channel.',
                'Campaign objectives, brand guidelines, available footage, product information, subject-matter reviewers, and usage rights for source material.',
                'Video distribution can be aligned with website landing pages, social channels, advertising accounts, and campaign analytics.',
                'Evaluate watch time, meaningful completion, qualified clicks, and the next action viewers take after a video.',
                'Agree the audience and intended action first, then prepare a script and storyboard before production.',
            ],
            'paid-marketing' => [
                'Campaign structure, audience or keyword selection, ad creatives, landing-page alignment, budget planning, and conversion tracking.',
                'Your offer, target geography, indicative media budget, past campaign data, landing pages, and an agreed definition of a qualified lead.',
                'Advertising platforms can be linked with analytics and CRM conversion events using appropriate consent and access controls.',
                'Measure cost per qualified enquiry, conversion rate, attributable revenue where reliable, and budget use; results are not guaranteed.',
                'Audit the offer and conversion path, validate measurement, then launch a controlled test with a clear review budget.',
            ],
            'email-marketing' => [
                'Permission-based segmentation, lifecycle journeys, campaign templates, automation rules, and deliverability checks.',
                'A lawful source of subscriber data, consent records where required, brand assets, lifecycle events, and your email platform details.',
                'Email journeys can use approved CRM or ecommerce events while keeping unsubscribe and preference handling consistent.',
                'Review deliverability, useful clicks, conversion quality, unsubscribes, and engagement by segment rather than relying solely on opens.',
                'Check list quality and sending-domain configuration before building an initial journey and approval process.',
            ],
            'content-marketing' => [
                'Audience research, topic mapping, editorial calendars, content briefs, drafting, review workflows, and distribution planning.',
                'Your audience questions, product expertise, brand tone, existing content, subject-matter reviewers, and approval requirements.',
                'Content can be planned around CMS publishing, SEO priorities, email distribution, social channels, and lead-capture journeys.',
                'Track relevant readership, engaged visits, useful enquiries, assisted conversions, and the freshness of important pages.',
                'Map customer questions to business priorities, then agree a small set of briefs and an editorial review cycle.',
            ],
            'orm-services' => [
                'Brand-mention monitoring, review-response guidelines, escalation workflows, and a plan for improving accurate public information.',
                'Business listings, verified account access, known reputation concerns, review policies, and contacts who can investigate customer issues.',
                'Monitoring and response processes can connect to supported listing platforms, support systems, and internal escalation channels.',
                'Review response times, resolved issues, listing accuracy, and sentiment trends; removal of legitimate criticism cannot be guaranteed.',
                'Establish a baseline of public listings and feedback, then agree response ownership and escalation rules.',
            ],
            'web-development' => [
                'Responsive page layouts, content architecture, accessible components, enquiry forms, performance planning, and CMS workflows.',
                'Brand assets, page requirements, draft copy, existing URLs, hosting information, and any integrations or migration constraints.',
                'A website can connect to CRM, analytics, payment, booking, or support tools through their supported APIs and agreed data flows.',
                'Use page speed, accessibility checks, form reliability, content maintainability, and qualified enquiries as practical acceptance measures.',
                'Define the audience and conversion journey, then approve a sitemap and wireframes before implementation.',
            ],
            'mobile-app-development' => [
                'User journeys, mobile interface design, platform planning, backend integration, testing, and release preparation.',
                'Target devices, supported operating systems, core tasks, authentication requirements, notification needs, and store-account ownership.',
                'Mobile apps typically communicate with secured backend APIs and can connect to approved payment, location, or messaging services.',
                'Review task completion, crash rates, responsiveness, accessibility, and adoption of the core workflows after release.',
                'Validate the primary user journeys and platform choices with a prototype before estimating the full build.',
            ],
            'custom-application' => [
                'Workflow discovery, role-based interfaces, approval steps, business rules, reporting, and integrations tailored to your operations.',
                'Examples of current spreadsheets or tools, process diagrams, user roles, exceptions, and the decisions each workflow must support.',
                'Custom applications can exchange data with existing business systems through documented APIs, imports, or scheduled integration jobs.',
                'Compare manual effort, processing time, error rates, and successful completion of agreed business scenarios.',
                'Choose one high-value workflow, document its rules, and build a prioritized backlog around a small pilot.',
            ],
            'salesforce-erpnext-services' => [
                'Process mapping, CRM or ERP configuration, data-field alignment, migration planning, permissions, and integration requirements.',
                'Current lead-to-order processes, source-data samples, reporting needs, existing customizations, and licensed platform access.',
                'Supported Salesforce or ERPNext APIs can connect sales, finance, inventory, and operational records with clear ownership and retry rules.',
                'Check data quality, pipeline completeness, process adoption, reconciliation accuracy, and the reliability of synchronization jobs.',
                'Map the current business process and data owners before selecting configuration changes or migration steps.',
            ],
            'saas-application' => [
                'Tenant architecture, account onboarding, roles, subscription workflows, administration, and an operational monitoring plan.',
                'Target customer segments, tenant-isolation needs, pricing assumptions, key workflows, and expected usage patterns.',
                'SaaS products can integrate billing, authentication, messaging, and customer-support services through documented contracts and webhooks.',
                'Track onboarding completion, activation, subscription events, application reliability, and tenant-specific performance.',
                'Validate the smallest useful product and tenant model before committing to advanced billing or enterprise features.',
            ],
            'api-development' => [
                'API contracts, authentication, validation, versioning, error responses, documentation, and automated integration tests.',
                'The systems exchanging data, sample payloads, ownership of each field, expected volumes, and access-control requirements.',
                'APIs can connect websites, mobile apps, CRMs, and partner services with explicit contracts, rate limits, and retry behavior.',
                'Measure response time, error rates, contract compatibility, integration success, and observability of failed requests.',
                'Agree a small set of resource definitions and example requests, then review an API specification before coding.',
            ],
            'software-development' => [
                'Requirements discovery, architecture, iterative implementation, testing, deployment planning, and maintainable technical documentation.',
                'Business objectives, user groups, existing system constraints, data examples, and acceptance criteria for critical workflows.',
                'Software can connect with existing identity, business, and reporting systems using agreed interfaces and integration boundaries.',
                'Evaluate delivery against accepted business scenarios, defect trends, operational performance, and ease of future maintenance.',
                'Run discovery to identify the highest-risk requirements, then prioritize a tested first release.',
            ],
            'whatsapp-integration' => [
                'Business-messaging workflows, approved template use, opt-in handling, webhook processing, and support or CRM routing.',
                'Business-account ownership, expected message journeys, opt-in sources, template requirements, and the systems receiving conversations.',
                'Supported WhatsApp Business Platform interfaces can connect customer events to CRM, help-desk, and order-status workflows.',
                'Track delivery status, useful replies, resolution time, opt-outs, and compliance with the platform’s current messaging rules.',
                'Validate the business account and consent journey, then pilot one narrowly defined messaging workflow.',
            ],
        ];
        $profile = $profiles[$service->slug] ?? [
            "The {$name} page describes a capability that should be scoped around your users, content, and intended business outcomes.",
            "Prepare the workflow, source material, current systems, and acceptance criteria relevant to {$name}.",
            "Connections for {$name} should use supported interfaces and explicitly documented data ownership.",
            "Measure {$name} against agreed business scenarios, reliability expectations, and user feedback.",
            "Start {$name} with a short discovery session and a prioritized list of requirements.",
        ];

        return [
            ["What is included in {$name}?", $profile[0]],
            ["What should we prepare before starting {$name}?", $profile[1]],
            ["How can {$name} connect with our existing tools?", $profile[2]],
            ["How will progress be measured for {$name}?", $profile[3]],
            ["What is the first step for a {$name} project?", $profile[4]],
        ];
    }

    private function industryFaqs(Industry $industry): array
    {
        $name = $industry->name;
        $profiles = [
            'ecommerce-multivendor' => [
                'Seller onboarding, product catalogs, stock visibility, checkout, order routing, and settlement reporting.',
                'Seller records, product attributes, inventory rules, shipping requirements, and examples of order exceptions.',
                'Payment gateways, inventory systems, shipping providers, accounting tools, and customer-support platforms.',
                'Vendor permissions, refund authorization, reconciliation, payment-data boundaries, and audit trails.',
                'Pilot one seller-to-order journey and verify inventory, fulfilment, and settlement before adding more vendors.',
            ],
            'real-estate-and-construction' => [
                'Property listings, lead assignment, site-visit scheduling, document tracking, and construction milestone reporting.',
                'Property and project records, lead sources, approval steps, site-progress reports, and user responsibilities.',
                'CRM platforms, mapping tools, document repositories, accounting systems, and approved communication channels.',
                'Project-level permissions, document version history, approval records, and controlled access to buyer information.',
                'Pilot a lead-to-site-visit workflow or a single project milestone dashboard before extending the system.',
            ],
            'manufacturing' => [
                'Production planning, work orders, inventory movement, quality checks, maintenance requests, and operational reporting.',
                'Product and material masters, bill-of-material examples, production steps, quality criteria, and downtime categories.',
                'ERP, warehouse systems, approved machine-data interfaces, maintenance software, and business-intelligence tools.',
                'Operator roles, traceability, approved process changes, production-data quality, and recovery procedures.',
                'Select one production line or inventory process and validate the records against actual shop-floor activity.',
            ],
            'media-and-entertainment' => [
                'Editorial planning, content approvals, asset libraries, publishing workflows, audience subscriptions, and campaign reporting.',
                'Content types, rights information, editorial roles, publication schedules, and existing audience segments.',
                'CMS platforms, media storage, streaming or delivery services, advertising tools, and subscription systems.',
                'Publishing permissions, content rights, asset access, moderation rules, and version history.',
                'Pilot one editorial workflow from brief to approved publication and check distribution and analytics.',
            ],
            'medical-and-healthcare' => [
                'Appointment requests, care-team coordination, administrative intake, service information, and operational scheduling.',
                'The intended care or administrative workflow, data classifications, user roles, consent requirements, and approved record formats.',
                'Existing clinical or practice systems through their approved interfaces, plus scheduling and notification tools.',
                'Sensitive-data handling, role-based access, consent records, audit logging, and jurisdiction-specific requirements reviewed with qualified stakeholders.',
                'Start with a clearly bounded administrative workflow and validate privacy and access requirements before handling real patient data.',
            ],
            'personal-beauty-care' => [
                'Appointment booking, staff scheduling, service catalogs, membership management, product sales, and client follow-ups.',
                'Service durations, pricing rules, staff availability, location information, and customer preference requirements.',
                'Booking systems, payment services, point-of-sale tools, inventory platforms, and consent-based messaging.',
                'Staff access, customer privacy, cancellation policies, loyalty rules, and controlled use of consultation information.',
                'Pilot booking and reminders for one location, then confirm staff availability and customer communication.',
            ],
            'edtech-and-e-learning' => [
                'Learner onboarding, course catalogs, enrollment, lesson delivery, assignments, assessments, and progress reporting.',
                'Learner roles, course structure, assessment rules, accessibility needs, and examples of learning content.',
                'Learning-management platforms, video classrooms, payment tools, identity providers, and approved content repositories.',
                'Learner-data permissions, assessment integrity, accessibility, parental or institutional requirements where applicable, and content ownership.',
                'Pilot one complete course journey and verify enrollment, lesson access, assessment, and progress records.',
            ],
            'travel-and-hospitality' => [
                'Availability searches, booking requests, guest communication, itinerary management, cancellations, and service coordination.',
                'Inventory sources, rate plans, booking rules, cancellation conditions, location data, and guest-support procedures.',
                'Property or reservation systems, channel managers, payment gateways, mapping tools, and guest-service channels.',
                'Availability consistency, booking confirmation, cancellation authorization, payment boundaries, and guest-data access.',
                'Pilot one search-to-confirmation journey and test availability changes, cancellations, and notification failures.',
            ],
            'transportation-and-logistics' => [
                'Shipment booking, dispatch, status tracking, proof of delivery, fleet maintenance, and exception reporting.',
                'Shipment fields, service areas, vehicle information, delivery milestones, and examples of failed or delayed deliveries.',
                'Transport-management systems, supported GPS services, warehouse tools, customer portals, and accounting platforms.',
                'Dispatcher and driver permissions, event traceability, proof-of-delivery handling, and controlled access to location data.',
                'Pilot one dispatch-to-delivery route and reconcile tracking events with actual shipment handovers.',
            ],
            'oil-and-gas' => [
                'Asset registers, maintenance scheduling, inspection records, contractor coordination, and operational dashboards.',
                'Asset identifiers, maintenance routines, inspection templates, approval roles, and examples of operational reports.',
                'Approved enterprise asset-management, ERP, inspection, and reporting systems within agreed integration boundaries.',
                'Site and contractor permissions, record integrity, change approval, safety-related review, and restricted operational-network access.',
                'Begin with a non-safety-critical reporting or maintenance workflow and review integration boundaries with the relevant specialists.',
            ],
            'finance-and-insurance' => [
                'Customer onboarding, application tracking, document collection, approval workflows, service requests, and management reporting.',
                'Product rules, required documents, decision ownership, user permissions, and the regulatory constraints relevant to the engagement.',
                'Approved CRM, policy, accounting, identity-verification, and reporting interfaces provided by the organization.',
                'Sensitive-data access, approval segregation, audit trails, retention requirements, and compliance review by qualified stakeholders.',
                'Pilot a bounded service or document workflow using test data before expanding to regulated or decision-critical processes.',
            ],
            'other-industries' => [
                'Business-specific intake, approvals, case tracking, customer portals, integration tasks, and management dashboards.',
                'A process map, the user groups involved, representative data, existing tools, and the exceptions that cause manual effort.',
                'Your existing business systems through supported APIs, approved imports, or explicitly defined data-exchange jobs.',
                'Role-based access, data ownership, approval history, operational recovery, and any industry-specific obligations identified during discovery.',
                'Choose one measurable workflow and validate a small pilot before expanding the scope.',
            ],
        ];
        $profile = $profiles[$industry->slug] ?? [
            "Customer and operational workflows specific to {$name}, identified through discovery rather than assumed from a generic feature list.",
            "Bring representative {$name} processes, user roles, source records, and reporting requirements.",
            "Integrations for {$name} depend on the supported interfaces of your current operational systems.",
            "Access, traceability, data handling, and sector-specific requirements for {$name} should be documented with your stakeholders.",
            "Pilot one high-priority {$name} workflow and compare it against an agreed baseline.",
        ];

        return [
            ["Which digital workflows can support {$name} businesses?", $profile[0]],
            ["What information is needed to plan a {$name} solution?", $profile[1]],
            ["Which existing systems can a {$name} project connect to?", $profile[2]],
            ["What controls should be considered for {$name} projects?", $profile[3]],
            ["How should a {$name} pilot project begin?", $profile[4]],
        ];
    }

    private function articles(): array
    {
        return [
            [
                'title' => 'Planning a Business Website That Turns Visits into Enquiries',
                'slug' => 'planning-a-business-website-that-turns-visits-into-enquiries',
                'excerpt' => 'A practical approach to audience research, page structure, enquiry journeys, and website measurement before development begins.',
                'image' => 'assets/images/tech-development/web-development.webp',
                'category' => 'Web Development',
                'tags' => ['Website Planning', 'User Experience', 'Sample Content'],
                'html' => <<<'HTML'
<p>A business website should help a visitor understand the offer, decide whether it is relevant, and take a useful next step. Visual design matters, but a project becomes easier to evaluate when the customer journey is defined before the first page is built.</p>
<h2>Start with the visitor's decision</h2>
<p>Identify the main audience groups and the questions each group needs answered. A first-time visitor may need an explanation of the service, while a returning stakeholder may be looking for implementation details or a way to discuss a specific requirement.</p>
<h2>Build a purposeful page structure</h2>
<p>Map those questions to a small set of clear pages. Give every important service its own explanation, use descriptive navigation labels, and connect related topics with internal links. Avoid creating pages simply to repeat the same wording under different headings.</p>
<h2>Make enquiries useful for both sides</h2>
<p>An enquiry form should collect enough context to start a meaningful conversation without demanding a full specification. Ask for the business objective, public website URL where relevant, intended users, and the main constraint. Do not ask visitors to submit credentials or sensitive records.</p>
<h2>Plan content, accessibility, and performance together</h2>
<p>Write headings that explain the page, provide meaningful image descriptions, and check keyboard navigation. Choose appropriately sized images and review the mobile experience early. These decisions are usually easier to make during planning than after a large site has been assembled.</p>
<h2>Agree how the website will be reviewed</h2>
<p>Define acceptance checks for responsive layouts, working forms, content editing, and important user journeys. Establish a measurement baseline for useful enquiries and relevant traffic, then improve the website based on evidence rather than treating launch as the end of the project.</p>
HTML,
                'faqs' => [
                    ['What should be decided before designing a business website?', 'Identify the intended audiences, the questions they need answered, the main conversion action, and the content owners. These decisions provide a practical basis for the sitemap and wireframes.'],
                    ['How many pages should a small business website have?', 'Use as many pages as needed to explain distinct offers and answer important customer questions clearly. There is no universal page count; unnecessary duplicate pages can make navigation and maintenance harder.'],
                    ['What makes an enquiry form more useful?', 'Collect the business objective and enough project context to support a follow-up discussion. Keep the form understandable, test validation and delivery, and avoid asking for sensitive information.'],
                    ['Should website accessibility be considered before development?', 'Yes. Heading structure, meaningful labels, keyboard interaction, contrast, and content alternatives should influence design and implementation from the beginning.'],
                    ['How can I evaluate whether a new website is helping?', 'Compare agreed measures such as qualified enquiries, successful form submissions, relevant landing-page traffic, and usability feedback against a baseline. Account for changes in marketing activity and audience mix.'],
                ],
            ],
            [
                'title' => 'A Practical Roadmap for Custom Software Development',
                'slug' => 'a-practical-roadmap-for-custom-software-development',
                'excerpt' => 'Turn a manual business process into a manageable software project using workflow discovery, a focused pilot, and clear acceptance criteria.',
                'image' => 'assets/images/tech-development/software-development.webp',
                'category' => 'Software Development',
                'tags' => ['Custom Software', 'Workflow Automation', 'Sample Content'],
                'html' => <<<'HTML'
<p>Custom software is most useful when it addresses a specific operating problem: repeated data entry, unclear approvals, disconnected systems, or a process that has outgrown its spreadsheets. A disciplined roadmap connects the software to that problem rather than starting with a long list of features.</p>
<h2>Describe the current workflow</h2>
<p>Follow one real task from the initial request to completion. Record who participates, what information is entered, where decisions are made, and what happens when the standard process cannot be followed. Exceptions often reveal more important requirements than the happy path.</p>
<h2>Choose a narrow first release</h2>
<p>Select a workflow with a clear owner and a measurable outcome. A first release might replace one approval queue or provide one reliable integration. Keeping the scope bounded makes it easier to test assumptions and gather useful feedback before the application expands.</p>
<h2>Define data ownership and integration boundaries</h2>
<p>Agree which system owns each important record and how changes will be exchanged. Specify authentication, validation, retry behavior, and a way to investigate failures. A visible error queue is often more useful than an integration that silently drops a record.</p>
<h2>Write acceptance criteria with the users</h2>
<p>Describe the business scenarios that must work, including role permissions, incomplete inputs, duplicates, and approval exceptions. Use demonstrations and test data to confirm the behavior. This gives reviewers a concrete basis for accepting a milestone.</p>
<h2>Prepare the operating handover</h2>
<p>Plan deployment, backups, access ownership, monitoring, and support responsibilities before launch. Document how a routine administrator can manage users and diagnose common issues. Treat maintainability as part of delivery rather than a task to postpone indefinitely.</p>
HTML,
                'faqs' => [
                    ['When is custom software more suitable than a spreadsheet?', 'Consider it when several users need controlled access, approval history, reliable integrations, or workflows that are becoming difficult to maintain safely in shared spreadsheets.'],
                    ['What is a good first custom-software milestone?', 'Choose a complete but narrowly defined workflow with a responsible business owner and clear acceptance checks. A usable pilot produces better feedback than many unfinished features.'],
                    ['How should integration failures be handled?', 'Document validation and retry behavior, preserve enough context to investigate a failed exchange, and define who reviews unresolved errors. Do not assume every external API request will succeed.'],
                    ['Who should approve software acceptance criteria?', 'Business process owners and representative users should help define and review the criteria, alongside the delivery team. Technical completion alone does not confirm that the workflow fits operations.'],
                    ['What belongs in the software handover?', 'Include deployment information, access ownership, operating instructions, backup expectations, monitoring, and agreed support responsibilities, together with the documentation needed to maintain the application.'],
                ],
            ],
            [
                'title' => 'Connecting SEO, Content and Paid Campaigns for Sustainable Growth',
                'slug' => 'connecting-seo-content-and-paid-campaigns-for-sustainable-growth',
                'excerpt' => 'Align search intent, helpful content, advertising, and lead measurement around one coherent customer journey instead of isolated channel targets.',
                'image' => 'assets/images/seo-tools-retrotech.webp',
                'category' => 'Digital Marketing',
                'tags' => ['SEO', 'Content Marketing', 'Paid Campaigns', 'Sample Content'],
                'html' => <<<'HTML'
<p>Search optimization, content, and advertising work on different timescales, but they often lead the same audience toward the same business decision. Planning them together can expose gaps that separate channel reports overlook.</p>
<h2>Map intent before choosing a channel</h2>
<p>Identify whether a visitor is researching a problem, comparing approaches, or ready to enquire. An educational article can answer an early question, while a focused service page can explain the offer and an advertising landing page can support a more specific campaign.</p>
<h2>Make the destination match the promise</h2>
<p>Use consistent language between the search result or advert and the page a visitor reaches. Explain the offer clearly, support relevant questions, and provide an appropriate next action. Sending every visitor to a generic homepage can hide the reason they clicked.</p>
<h2>Use content to answer real objections</h2>
<p>Build briefs around questions customers actually ask: suitability, preparation, integrations, responsibilities, and evaluation criteria. Subject-matter review helps avoid confident but unsupported claims. Keep important pages current instead of focusing only on the number of new posts.</p>
<h2>Measure useful enquiries, not just clicks</h2>
<p>Agree what counts as a qualified enquiry and how a lead moves into the CRM. Validate form tracking and campaign attribution, and document the limits of the available data. More traffic is not automatically more business value.</p>
<h2>Review results as a connected journey</h2>
<p>Look at the message, landing page, audience, and follow-up process together. A campaign may need a clearer offer rather than a larger budget. An organic page may need more useful information rather than another keyword variation. Use a small, evidence-led test to decide the next improvement.</p>
HTML,
                'faqs' => [
                    ['Why should SEO and paid campaigns share a landing-page plan?', 'They often address overlapping customer intentions. A shared plan helps ensure that the message, offer, measurement, and next action are consistent while still allowing channel-specific tests.'],
                    ['Does paid advertising replace SEO?', 'No. Advertising and organic search have different costs, operating rules, and timelines. Choose their roles based on the audience and objectives rather than assuming one permanently replaces the other.'],
                    ['What makes a content brief useful to a business?', 'A useful brief identifies the audience question, the intended decision, the subject-matter evidence, the next action, and the review owner. It should do more than repeat a target keyword.'],
                    ['Which marketing measurements should we review first?', 'Start with reliable form tracking, qualified enquiry definitions, landing-page conversion, and how leads are followed up. Interpret channel metrics alongside those business outcomes.'],
                    ['Can a coordinated marketing plan guarantee sales growth?', 'No. Results depend on the offer, audience, competition, implementation, budget, and follow-up process. A coordinated plan supports clearer testing and learning but is not a guarantee of revenue.'],
                ],
            ],
        ];
    }
}
