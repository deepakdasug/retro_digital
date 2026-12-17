<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Contact;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    private function populateLists(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        User::factory()->count(11)->create();

        foreach (range(1, 12) as $number) {
            $suffix = sprintf('%02d', $number);
            Contact::create([
                'name' => "Contact {$suffix}", 'email' => "contact{$suffix}@example.com",
                'phone' => '1234567890', 'service' => 'SEO', 'company_name' => 'Example',
            ]);
            BlogPost::create([
                'title' => "Article {$suffix}", 'slug' => "article-{$suffix}", 'excerpt' => 'Article summary.',
                'author_name' => 'Author', 'content_blocks' => [], 'is_published' => true,
            ]);
            Testimonial::create([
                'name' => "Reviewer {$suffix}", 'content' => 'Great service.', 'rating' => $number <= 6 ? 5 : 3,
            ]);
            Faq::create(['question' => "Question {$suffix}?", 'answer' => 'Answer', 'view_order' => $number]);
            Industry::create(['name' => "Industry {$suffix}", 'slug' => "industry-{$suffix}", 'view_order' => $number]);
            foreach (['services', 'others'] as $section) {
                Service::create([
                    'title' => "Page {$suffix}", 'slug' => "{$section}-{$suffix}", 'page_section' => $section,
                ]);
            }
            Role::create(['name' => "custom-role-{$suffix}", 'guard_name' => 'web']);
        }
    }

    public function test_dashboard_lists_have_independent_pages_and_keep_complete_overview_totals(): void
    {
        $this->populateLists();
        $first = $this->get(route('admin.dashboard', ['tab' => 'overview']))->assertOk();
        $lists = [
            'contactRecords' => ['contacts_page', 'contacts', null, 'Contacts'],
            'blogRecords' => ['blogs_page', 'blogs', null, 'Blog articles'],
            'testimonials' => ['testimonials_page', 'testimonials', null, 'Testimonials'],
            'faqs' => ['faqs_page', 'faqs', null, 'FAQs'],
            'servicePages' => ['services_page', 'webpage', 'services', 'Services'],
            'otherPages' => ['others_page', 'webpage', 'others', 'Other pages'],
            'industries' => ['industries_page', 'webpage', 'industries', 'Industries'],
            'roles' => ['roles_page', 'roles', null, 'Roles'],
            'allUsers' => ['users_page', 'roles', null, 'Users'],
        ];

        foreach ($lists as $variable => [$pageName, $tab, $record, $label]) {
            $paginator = $first->viewData($variable);
            $this->assertCount(10, $paginator);
            $this->assertSame(12, $paginator->total());
            $first->assertSee('aria-label="'.$label.' pagination"', false);
            parse_str(parse_url($paginator->nextPageUrl(), PHP_URL_QUERY), $query);
            $this->assertEquals(2, $query[$pageName]);
            $this->assertSame($tab, $query['tab']);
            if ($record !== null) {
                $this->assertSame($record, $query['record']);
            }

            $second = $this->get($paginator->nextPageUrl())->assertOk();
            $nextPaginator = $second->viewData($variable);
            $this->assertCount(2, $nextPaginator);
            $this->assertSame(2, $nextPaginator->currentPage());
            $this->assertEmpty(array_intersect($paginator->pluck('id')->all(), $nextPaginator->pluck('id')->all()));
            $this->assertSame($this->overviewHtml($first->getContent()), $this->overviewHtml($second->getContent()));
            $second->assertViewHas('testimonialsCount', 12)
                ->assertViewHas('averageRating', '4.0')
                ->assertViewHas('fiveStarCount', 6)
                ->assertViewHas('publishedBlogs', 12)
                ->assertViewHas('companyEnquiries', 12)
                ->assertSee('value="custom-role-12"', false);
        }
    }

    public function test_webpage_search_finds_records_beyond_the_first_page_and_keeps_the_search_in_links(): void
    {
        $this->populateLists();
        $result = $this->get(route('admin.dashboard', [
            'tab' => 'webpage', 'record' => 'others', 'webpage_search' => 'Page 12',
        ]))->assertOk();
        $result->assertSeeInOrder(['Total webpages', '<strong>36</strong>', '12 service pages'], false);
        $this->assertSame(1, $result->viewData('otherPages')->total());
        $this->assertSame('others-12', $result->viewData('otherPages')->first()->slug);
        $this->assertSame(1, $result->viewData('servicePages')->total());

        $result = $this->get(route('admin.dashboard', [
            'tab' => 'webpage', 'record' => 'others', 'webpage_search' => 'Page',
        ]))->assertOk();
        $next = $result->viewData('otherPages')->nextPageUrl();
        $this->assertStringContainsString('webpage_search=Page', $next);
        $this->get($next)->assertOk()->assertViewHas('webpageSearch', 'Page');

        $this->get(route('admin.dashboard', ['webpage_search' => 'No matching record']))
            ->assertOk()->assertViewHas('servicePages', fn ($pages) => $pages->total() === 0);
    }

    public function test_standalone_admin_lists_are_paginated(): void
    {
        $this->populateLists();
        foreach ([
            ['admin.testimonials.index', 'testimonials', 'page'],
            ['admin.faqs.index', 'faqs', 'page'],
            ['admin.industries.index', 'industries', 'page'],
            ['admin.webpages.index', 'pages', 'page'],
            ['admin.roles.index', 'roles', 'roles_page'],
            ['admin.roles.index', 'users', 'users_page'],
        ] as [$route, $variable, $pageName]) {
            $response = $this->get(route($route, [$pageName => 2]))->assertOk();
            $paginator = $response->viewData($variable);
            $this->assertSame(2, $paginator->currentPage());
            $this->assertSame(10, $paginator->perPage());
            $this->assertNotEmpty($paginator->items());
            if ($route === 'admin.roles.index') {
                $response->assertSee('value="custom-role-12"', false);
            }
        }
    }

    private function overviewHtml(string $html): string
    {
        $document = new \DOMDocument;
        @$document->loadHTML($html);

        return $document->saveHTML($document->getElementById('section-overview'));
    }
}
