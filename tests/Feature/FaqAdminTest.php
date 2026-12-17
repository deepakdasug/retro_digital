<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\Slug;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FaqAdminTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_faq_database_does_not_contain_seo_columns(): void
    {
        $this->assertFalse(Schema::hasColumn('faqs', 'meta_title'));
        $this->assertFalse(Schema::hasColumn('faqs', 'meta_description'));
    }

    public function test_admin_can_manage_faqs(): void
    {
        $admin = $this->createAdminUser();
        $faq = Faq::create([
            'question' => 'How does delivery work?',
            'answer' => 'We arrange delivery with you.',
            'category' => 'Orders',
            'view_order' => 1,
            'is_published' => true,
        ]);

        $index = $this->actingAs($admin)->get(route('admin.faqs.index'));
        $index->assertOk();
        $index->assertSee('Add FAQ');
        $index->assertSee('How does delivery work?');
        $index->assertSee('data-admin-tab="faqs"', false);

        $this->get(route('admin.faqs.create'))
            ->assertOk()
            ->assertSee('Save FAQ')
            ->assertDontSee('SEO title')
            ->assertDontSee('SEO description');
        $this->get(route('admin.faqs.edit', $faq))
            ->assertOk()
            ->assertSee('How does delivery work?');

        $this->post(route('admin.faqs.store'), [
            'question' => 'Can I change my order?',
            'answer' => 'Contact us to update your order.',
            'category' => 'Orders',
            'view_order' => 3,
            'is_published' => 1,
        ])->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseHas('faqs', [
            'question' => 'Can I change my order?',
            'created_by' => $admin->id,
            'is_published' => true,
        ]);

        $this->put(route('admin.faqs.update', $faq), [
            'question' => 'How are orders delivered?',
            'answer' => 'We coordinate delivery with you.',
            'category' => 'Orders',
            'view_order' => 2,
            'is_published' => 1,
        ])->assertRedirect(route('admin.faqs.index'));

        $this->assertDatabaseHas('faqs', [
            'id' => $faq->id,
            'question' => 'How are orders delivered?',
            'view_order' => 2,
            'is_published' => true,
            'updated_by' => $admin->id,
        ]);

        $this->delete(route('admin.faqs.destroy', $faq))
            ->assertRedirect(route('admin.faqs.edit', $faq));

        $this->assertSoftDeleted('faqs', ['id' => $faq->id]);
    }

    public function test_dashboard_has_an_faq_section_and_add_action(): void
    {
        $admin = $this->createAdminUser();
        Faq::create([
            'question' => 'Where can I get support?',
            'answer' => 'Contact our support team.',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('id="section-faqs"', false);
        $response->assertSee('Add FAQ');
        $response->assertSee('Where can I get support?');
    }

    public function test_both_admin_lists_filter_before_pagination_and_keep_the_selected_options(): void
    {
        $this->actingAs($this->createAdminUser());
        $base = ['is_published' => true, 'render_page_slug' => 'repairs', 'answer' => 'Check the warranty.'];
        Faq::create(['question' => 'Awaiting publication?', 'is_published' => false] + $base);
        Faq::create(['question' => 'Other page?', 'render_page_slug' => 'repairs-old', 'category' => 'repairs'] + $base);
        Faq::create(['question' => 'Different topic?', 'answer' => 'Request a callback.'] + $base);
        foreach (range(1, 11) as $number) {
            Faq::create(['question' => "Repair number {$number}?"] + $base);
        }

        $filters = ['faq_search' => 'warranty', 'faq_page_slug' => 'repairs', 'faq_status' => 'published'];
        foreach (['admin.dashboard' => 'faqs_page', 'admin.faqs.index' => 'page'] as $route => $pageName) {
            $params = $route === 'admin.dashboard' ? ['tab' => 'faqs'] + $filters : $filters;
            $first = $this->get(route($route, $params))->assertOk()
                ->assertSee('name="faq_search"', false)
                ->assertSee('name="faq_page_slug" value="repairs"', false)
                ->assertDontSee('name="faq_category"', false)
                ->assertSee('name="faq_status"', false)
                ->assertSee('value="published" selected', false)
                ->assertViewHas('faqStatuses', fn ($statuses) => $statuses->all() === ['published', 'draft'])
                ->assertViewHas('faqs', fn ($faqs) => $faqs->total() === 11 && $faqs->count() === 10);

            $document = new \DOMDocument();
            @$document->loadHTML($first->getContent());
            $xpath = new \DOMXPath($document);
            $form = $xpath->query('//form[@aria-label="Filter FAQs"]')->item(0);
            $this->assertSame(route($route), $form->getAttribute('action'));
            $this->assertSame($params['tab'] ?? '', $xpath->evaluate('string(.//input[@name="tab"]/@value)', $form));
            $clear = $xpath->evaluate('string(.//a[.="Clear"]/@href)', $form);
            $this->assertSame(route($route, array_diff_key($params, $filters)), $clear);
            $this->get($clear)->assertOk()
                ->assertDontSee('All statuses')
                ->assertSee('disabled hidden selected>Select status</option>', false)
                ->assertViewHas('faqs', fn ($faqs) => $faqs->total() === 14);

            $next = $first->viewData('faqs')->nextPageUrl();
            parse_str(parse_url($next, PHP_URL_QUERY), $query);
            $this->assertEquals($params + [$pageName => 2], $query);
            $this->get($next)->assertOk()->assertViewHas('faqFilters', $filters)
                ->assertSee('Repair number 11?')->assertDontSee('Repair number 1?');
            $this->get(route($route, ['faq_status' => 'draft']))->assertOk()
                ->assertSee('Awaiting publication?')->assertDontSee('Repair number 1?')
                ->assertViewHas('faqs', fn ($faqs) => $faqs->total() === 1);
        }
    }

    public function test_draft_filter_stays_available_when_all_faqs_are_published(): void
    {
        $this->actingAs($this->createAdminUser());
        Faq::create(['question' => 'Published only?', 'answer' => 'Yes.', 'is_published' => true]);

        foreach (['admin.dashboard', 'admin.faqs.index'] as $route) {
            $this->get(route($route, ['faq_status' => 'draft']))
                ->assertOk()
                ->assertSee('value="draft" selected>Draft</option>', false)
                ->assertSee('No matching FAQs')
                ->assertDontSee('Published only?')
                ->assertViewHas('faqStatuses', fn ($statuses) => $statuses->all() === ['published', 'draft']);
        }
    }

    public function test_page_slug_filter_uses_live_database_suggestions_on_both_admin_lists(): void
    {
        $this->actingAs($this->createAdminUser());
        Slug::create(['slug' => 'lookup-support', 'category' => 'page']);

        foreach (['admin.dashboard', 'admin.faqs.index'] as $route) {
            $this->get(route($route))->assertOk()
                ->assertSee('for="faq-page-slug">Category', false)
                ->assertSee('placeholder="Enter category"', false)
                ->assertSee('data-input="faq-page-slug"', false)
                ->assertSee('data-search-url="'.route('admin.slugs.index').'"', false)
                ->assertSee('js/slug-autocomplete.js', false)
                ->assertDontSee('lookup-support');
        }

        $lookup = route('admin.slugs.index', ['q' => 'lookup-']);
        $this->getJson($lookup)->assertExactJson(['lookup-support']);
        Slug::create(['slug' => 'lookup-services', 'category' => 'service']);
        $this->getJson($lookup)->assertExactJson(['lookup-services', 'lookup-support']);
    }

    public function test_search_treats_wildcards_literally_and_empty_results_keep_available_statuses(): void
    {
        $this->actingAs($this->createAdminUser());
        $faq = Faq::create(['question' => 'Is this 100% covered?', 'answer' => 'Yes.', 'category' => 'Coverage']);
        Faq::create(['question' => 'Does this cost 1000?', 'answer' => 'No.', 'category' => '']);
        Faq::create(['question' => 'Removed?', 'answer' => 'Yes.', 'category' => 'Archived', 'is_published' => true])->delete();

        $this->get(route('admin.faqs.index', ['faq_search' => ' 100% ']))->assertOk()
            ->assertViewHas('faqs', fn ($faqs) => $faqs->pluck('id')->all() === [$faq->id]);
        $this->get(route('admin.dashboard', ['tab' => 'faqs', 'faq_search' => 'no matches']))
            ->assertOk()->assertSee('No matching FAQs')->assertDontSee('No FAQs yet')
            ->assertViewHas('faqStatuses', fn ($statuses) => $statuses->all() === ['draft']);
    }

    public function test_public_faqs_page_renders_dynamic_database_content(): void
    {
        $published = Faq::create([
            'question' => 'What is the dynamic database question?',
            'render_page_slug' => 'faqs',
            'answer' => 'This answer comes straight from the MySQL database.',
            'category' => 'Database Testing',
            'view_order' => 1,
            'is_published' => true,
        ]);

        $draft = Faq::create([
            'question' => 'Hidden draft question?',
            'render_page_slug' => 'faqs',
            'answer' => 'This should not appear publicly.',
            'category' => 'Database Testing',
            'view_order' => 2,
            'is_published' => false,
        ]);

        $response = $this->get(route('faqs'));

        $response->assertOk();
        $response->assertSee('What is the dynamic database question?');
        $response->assertSee('This answer comes straight from the MySQL database.');
        $response->assertSee('Database Testing');
        $response->assertDontSee('Hidden draft question?');
        $response->assertDontSee('This should not appear publicly.');
    }
}
