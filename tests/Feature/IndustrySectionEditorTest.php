<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\IndustrySection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IndustrySectionEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_industry_editor_displays_add_section_card_matching_services(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'Healthcare',
            'slug' => 'healthcare',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.industries.editor', $industry));

        $response->assertOk();
        $response->assertSee('class="service-editor-brand" href="'.route('admin.dashboard', ['tab' => 'overview']).'"', false);
        $response->assertSee('Add a section');
        $response->assertSee('Choose a layout, fill in its fields, preview it, then add it to the page.');
        $response->assertSee('Section layout');
        $response->assertSee('Choose a reusable section layout');
        $response->assertSee('Preview layout');
        $response->assertSee('Insert at position');
        $response->assertSee('Add section');
        $response->assertSee('7 sections');
    }

    public function test_admin_can_preview_reusable_section_in_industry_editor(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'FinTech',
            'slug' => 'fintech',
            'is_published' => true,
        ]);

        $getPreview = $this->actingAs($admin)
            ->getJson(route('admin.industries.sections.preview', ['industry' => $industry, 'type' => 'rich_text']));
        $getPreview->assertOk()->assertJsonPath('name', 'Rich Text Block');

        $postPreview = $this->actingAs($admin)
            ->postJson(route('admin.industries.sections.preview', ['industry' => $industry, 'type' => 'rich_text']), [
                'content' => [
                    'eyebrow' => 'Compliance',
                    'heading' => 'Audit-Ready FinTech Stack',
                    'body' => 'Built with strict controls.',
                ],
            ]);
        $postPreview->assertOk();
        $this->assertStringContainsString('Audit-Ready FinTech Stack', $postPreview->json('html'));
    }

    public function test_admin_can_add_section_at_position_and_render_on_public_industry_page(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'FinTech',
            'slug' => 'fintech',
            'hero_title' => 'FinTech Engineering',
            'is_published' => true,
        ]);

        $storeResponse = $this->actingAs($admin)->post(route('admin.industries.sections.store', $industry), [
            'section_type' => 'rich_text',
            'view_order' => 2,
            'content' => [
                'eyebrow' => 'Compliance',
                'heading' => 'Audit-Ready FinTech Stack',
                'body' => 'Built with strict controls.',
            ],
        ]);
        $storeResponse->assertRedirect(route('admin.industries.editor', $industry));

        $industry->refresh()->load('sections');
        $this->assertCount(1, $industry->sections);
        $added = $industry->sections->first();
        $this->assertSame('rich_text', $added->section_type);
        $this->assertSame(
            ['builtin:hero', 'section:' . $added->id, 'builtin:intro', 'builtin:features', 'builtin:reasons', 'builtin:spotlight', 'builtin:faq', 'builtin:cta'],
            $industry->orderedSectionTokens()
        );

        $publicResponse = $this->get(route('industries.show', ['slug' => 'fintech']));
        $publicResponse->assertOk();
        $publicResponse->assertSee('Audit-Ready FinTech Stack');
    }

    public function test_admin_can_edit_reorder_and_remove_added_section_in_industry_editor(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'FinTech',
            'slug' => 'fintech',
            'hero_title' => 'FinTech Engineering',
            'is_published' => true,
        ]);
        $added = $industry->sections()->create([
            'section_type' => 'rich_text',
            'content' => ['eyebrow' => 'Old', 'heading' => 'Old Heading', 'body' => 'Old body'],
            'view_order' => 8,
            'is_active' => true,
        ]);
        $industry->update(['section_order' => array_merge(
            array_map(fn (string $k) => 'builtin:' . $k, Industry::BUILTIN_SECTIONS),
            ['section:' . $added->id]
        )]);

        $saveResponse = $this->actingAs($admin)->post(route('admin.industries.save', $industry), [
            'hero_title' => 'FinTech Engineering',
            'ordered_sections' => [
                'section:' . $added->id,
                'builtin:hero',
                'builtin:intro',
                'builtin:features',
                'builtin:reasons',
                'builtin:spotlight',
                'builtin:faq',
                'builtin:cta',
            ],
            'sections' => [
                $added->id => [
                    'is_active' => '1',
                    'content' => [
                        'eyebrow' => 'Updated Compliance',
                        'heading' => 'Updated FinTech Stack',
                        'body' => 'Updated body copy.',
                    ],
                ],
            ],
        ]);
        $saveResponse->assertRedirect(route('admin.industries.editor', $industry));

        $industry->refresh()->load('sections');
        $added = $industry->sections->first();
        $this->assertSame('Updated FinTech Stack', $added->content['heading']);
        $this->assertSame('section:' . $added->id, $industry->orderedSectionTokens()[0]);

        $removeResponse = $this->actingAs($admin)->post(route('admin.industries.save', $industry), [
            'hero_title' => 'FinTech Engineering',
            'removed_sections' => [$added->id],
            'ordered_sections' => [
                'builtin:hero',
                'builtin:intro',
                'builtin:features',
                'builtin:reasons',
                'builtin:spotlight',
                'builtin:faq',
                'builtin:cta',
            ],
        ]);
        $removeResponse->assertRedirect(route('admin.industries.editor', $industry));

        $this->assertDatabaseMissing('industry_sections', ['id' => $added->id]);
        $this->assertCount(0, $industry->fresh()->sections);
    }

    public function test_admin_can_preview_and_store_custom_section_on_industry(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'Logistics',
            'slug' => 'logistics',
            'is_published' => true,
        ]);

        $preview = $this->actingAs($admin)
            ->getJson(route('admin.industries.sections.preview', ['industry' => $industry, 'type' => 'custom']));
        $preview->assertOk()->assertJsonPath('customBuilder', true);

        $store = $this->actingAs($admin)->post(route('admin.industries.sections.store', $industry), [
            'section_type' => 'custom',
            'view_order' => 8,
            'content' => [
                'html' => '<section class="custom-ind"><h2>Fleet Telemetry</h2></section>',
                'css' => '.custom-ind { padding: 20px; }',
                'js' => '',
                'schema' => [],
                'values' => [],
            ],
        ]);
        $store->assertRedirect(route('admin.industries.editor', $industry));

        $section = IndustrySection::where('industry_id', $industry->id)->firstOrFail();
        $this->assertSame('custom', $section->section_type);
        $this->assertStringContainsString('Fleet Telemetry', $section->srcdoc);
    }

    public function test_opportunity_audit_preview_and_public_page_include_vibrant_styles_and_wrapper(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'Retail',
            'slug' => 'retail',
            'is_published' => true,
        ]);

        $editor = $this->actingAs($admin)->get(route('admin.industries.editor', $industry));
        $editor->assertOk();
        $editor->assertSee('css/service-page-vibrant.css', false);
        $editor->assertSee('class="service-editor-preview seo-service-page" data-insertion-content', false);

        $preview = $this->actingAs($admin)->postJson(route('admin.industries.sections.preview', [
            'industry' => $industry,
            'type' => 'seo_audit',
        ]));
        $preview->assertOk();
        $previewHtml = (string) $preview->json('html');
        $this->assertStringContainsString('seo-lp-audit', $previewHtml);
        $this->assertStringContainsString('seo-lp-audit-item seo-lift has-image', $previewHtml);

        $store = $this->actingAs($admin)->post(route('admin.industries.sections.store', $industry), [
            'section_type' => 'seo_audit',
            'view_order' => 8,
            'content' => [
                'kicker' => 'Retail Opportunity Audit',
                'title' => 'Where Commerce Teams Win',
            ],
        ]);
        $store->assertRedirect(route('admin.industries.editor', $industry));

        $public = $this->get(route('industries.show', ['slug' => $industry->slug]));
        $public->assertOk();
        $public->assertSee('css/service-page-vibrant.css', false);
        $public->assertSee('<div class="seo-service-page">', false);
        $public->assertSee('seo-lp-audit', false);
    }

    public function test_admin_can_update_industry_section_images_and_render_with_request_asset_url(): void
    {
        Storage::fake('public');
        config(['filesystems.disks.public.url' => 'http://different-app-url.test/storage']);

        $admin = User::factory()->create(['is_admin' => true]);
        $industry = Industry::create([
            'name' => 'Healthcare',
            'slug' => 'healthcare',
            'hero_title' => 'Healthcare Platforms',
            'intro_heading' => 'Healthcare Overview',
            'spotlight_heading' => 'Healthcare Security',
            'hero_image' => 'assets/images/enterprise.webp',
            'is_published' => true,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.industries.save', $industry), [
            'hero_title' => 'Healthcare Platforms',
            'hero_image' => 'assets/images/enterprise.webp',
            'hero_image_file' => UploadedFile::fake()->image('hero.jpg'),
            'intro_image_file' => UploadedFile::fake()->image('intro.png'),
            'spotlight_image_file' => UploadedFile::fake()->image('spotlight.webp'),
        ]);
        $response->assertRedirect(route('admin.industries.editor', $industry));

        $industry->refresh();
        $this->assertStringStartsWith('industries/', (string) $industry->hero_image);
        $this->assertStringStartsWith('industries/', (string) $industry->intro_image);
        $this->assertStringStartsWith('industries/', (string) $industry->spotlight_image);

        Storage::disk('public')->assertExists($industry->hero_image);
        Storage::disk('public')->assertExists($industry->intro_image);
        Storage::disk('public')->assertExists($industry->spotlight_image);

        $publicPage = $this->get(route('industries.show', ['slug' => 'healthcare']));
        $publicPage->assertOk();
        $publicPage->assertSee(asset('storage/' . $industry->hero_image), false);
        $publicPage->assertSee(asset('storage/' . $industry->intro_image), false);
        $publicPage->assertSee(asset('storage/' . $industry->spotlight_image), false);
        $publicPage->assertDontSee('http://different-app-url.test/storage', false);

        $editorPage = $this->actingAs($admin)->get(route('admin.industries.editor', $industry));
        $editorPage->assertOk();
        $editorPage->assertSee(asset('storage/' . $industry->hero_image), false);
    }
}
