<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SectionLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_service_editor_exposes_library_layouts_but_not_industry_hero(): void
    {
        $admin = $this->admin();
        $service = Service::create([
            'page_section' => 'services',
            'slug' => 'library-service',
            'title' => 'Library Service',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.webpages.editor', $service));

        $response->assertOk();
        foreach (['home_pillars', 'home_services', 'home_trust', 'home_comparison', 'home_blog', 'home_faq', 'industry_intro', 'industry_reasons'] as $type) {
            $response->assertSee('value="' . $type . '"', false);
        }
        $response->assertDontSee('value="industry_hero"', false);
        $response->assertSee('value="hero"', false);
        $response->assertSee('title="Open a service page with a headline and CTA."', false);
        $response->assertSee('data-layout-recommendation', false);
        $response->assertSee('data-section-preview-modal', false);
        $response->assertSee('data-open-saved-page-preview', false);
        $response->assertSee('data-saved-page-preview-frame', false);
    }

    public function test_industry_editor_exposes_library_layouts_and_industry_hero_only(): void
    {
        $admin = $this->admin();
        $industry = Industry::create([
            'name' => 'Healthcare',
            'slug' => 'healthcare',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.industries.editor', $industry));

        $response->assertOk();
        foreach (['home_pillars', 'home_services', 'home_trust', 'home_comparison', 'home_blog', 'home_faq', 'industry_intro', 'industry_reasons', 'industry_hero'] as $type) {
            $response->assertSee('value="' . $type . '"', false);
        }
        $response->assertDontSee('value="hero"', false);
        $response->assertSee('title="Open an industry landing page."', false);
        $response->assertSee('data-section-preview-modal', false);
    }

    public function test_every_library_layout_previews_and_stores_on_service_pages(): void
    {
        $admin = $this->admin();
        $service = Service::create([
            'page_section' => 'services',
            'slug' => 'preview-service',
            'title' => 'Preview Service',
        ]);

        $cases = [
            'home_pillars' => ['class' => 'pillar-tile-item', 'content' => ['heading' => 'Our Pillars', 'items' => [['title' => 'Alpha', 'description' => 'First pillar', 'kpi' => '100%']]]],
            'home_services' => ['class' => 'services-showcase-grid', 'content' => ['heading' => 'Our Solutions', 'items' => [['title' => 'Beta', 'description' => 'Service copy', 'tags' => 'Laravel, React', 'link' => '/contact']]]],
            'home_trust' => ['class' => 'why-stack-card', 'content' => ['heading' => 'Trust', 'items' => [['title' => 'Gamma', 'deliverables' => "A — B\nC — D"]]]],
            'home_comparison' => ['class' => 'retrotech-vs-agency-card', 'content' => ['heading' => 'Compare', 'items' => [['dimension' => 'Code', 'retro_status' => 'Owned', 'typical_status' => 'Rented']]]],
            'home_blog' => ['class' => 'home-blog-pro-grid', 'content' => ['heading' => 'News', 'items' => [['title' => 'Delta', 'excerpt' => 'Article copy', 'link' => '/blog']]]],
            'home_faq' => ['class' => 'faq-split-layout', 'content' => ['heading' => 'FAQ', 'items' => [['question' => 'Epsilon?', 'answer' => 'Yes.']]]],
            'industry_intro' => ['class' => 'ind-u-intro', 'content' => ['heading' => 'Overview', 'body' => 'Sector body']],
            'industry_reasons' => ['class' => 'ind-u-reasons', 'content' => ['heading' => 'Why', 'items' => [['title' => 'Zeta', 'description' => 'Reason copy']]]],
        ];

        foreach ($cases as $type => $case) {
            $preview = $this->actingAs($admin)->postJson(
                route('admin.webpages.sections.preview', ['service' => $service, 'type' => $type]),
                ['content' => $case['content']]
            );
            $preview->assertOk();
            $this->assertStringContainsString($case['class'], (string) $preview->json('html'), $type);

            $store = $this->actingAs($admin)->post(route('admin.webpages.sections.store', $service), [
                'section_type' => $type,
                'sort_order' => 1,
                'content' => $case['content'],
            ]);
            $store->assertRedirect(route('admin.webpages.editor', $service));
        }

        $this->assertSame(count($cases), $service->fresh()->sections()->count());
    }

    public function test_industry_hero_previews_and_stores_on_industry_pages(): void
    {
        $admin = $this->admin();
        $industry = Industry::create([
            'name' => 'FinTech',
            'slug' => 'fintech',
            'is_published' => true,
        ]);

        $content = [
            'eyebrow' => 'FinTech Solutions',
            'title' => 'FinTech Engineering',
            'description' => 'Compliance-ready platforms.',
            'primary_text' => 'Talk to us',
            'primary_link' => '/contact',
            'facts' => [['label' => 'SECTOR', 'value' => 'FinTech']],
        ];

        $preview = $this->actingAs($admin)->postJson(
            route('admin.industries.sections.preview', ['industry' => $industry, 'type' => 'industry_hero']),
            ['content' => $content]
        );
        $preview->assertOk();
        $this->assertStringContainsString('ind-u-hero', (string) $preview->json('html'));

        $this->actingAs($admin)->post(route('admin.industries.sections.store', $industry), [
            'section_type' => 'industry_hero',
            'sort_order' => 1,
            'content' => $content,
        ])->assertRedirect(route('admin.industries.editor', $industry));

        $this->get(route('industries.show', ['slug' => 'fintech']))
            ->assertOk()
            ->assertSee('FinTech Engineering');
    }
}
