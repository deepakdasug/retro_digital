<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_webpage_creation_selects_service_industry_or_other_page_layout(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $this->get(route('admin.webpages.create'))
            ->assertOk()
            ->assertSee('value="industries"', false)
            ->assertSee('value="others"', false);

        $industryResponse = $this->post(route('admin.webpages.store'), [
            'title' => 'Custom Industry',
            'slug' => 'custom-industry',
            'page_section' => 'industries',
        ]);

        $industry = Industry::where('slug', 'custom-industry')->firstOrFail();
        $industryResponse->assertRedirect(route('admin.industries.editor', $industry));
        $this->assertTrue($industry->is_published);

        $otherResponse = $this->post(route('admin.webpages.store'), [
            'title' => 'Other Landing Page',
            'slug' => 'other-landing-page',
            'page_section' => 'others',
        ]);

        $otherPage = Service::where('slug', 'other-landing-page')->firstOrFail();
        $otherResponse->assertRedirect(route('admin.webpages.editor', $otherPage));
        $this->assertSame('others', $otherPage->page_section);

        $serviceResponse = $this->post(route('admin.webpages.store'), [
            'title' => 'Custom Service',
            'slug' => 'custom-service',
            'page_section' => 'services',
        ]);
        $service = Service::where('slug', 'custom-service')->firstOrFail();
        $serviceResponse->assertRedirect(route('admin.webpages.editor', $service));
        $this->assertStringEndsWith('/admin/webpages/custom-service/editor', route('admin.webpages.editor', $service));
        $this->get("/admin/webpages/{$service->id}/editor")
            ->assertRedirect(route('admin.webpages.editor', $service));
        $this->get(route('admin.webpages.edit', $service))
            ->assertOk()
            ->assertSee('id="og_image_file" type="file"', false)
            ->assertSee('accept="image/jpeg,image/png,image/webp,image/gif"', false)
            ->assertSee('data-open-saved-page-preview', false)
            ->assertSee('data-saved-page-preview', false)
            ->assertSee(route('webpages.show', ['section' => 'services', 'slug' => 'custom-service']), false);

        $this->assertSame('services.layouts.service-default-layout', config('page_layouts.others.show'));
    }

    public function test_services_index_page_renders_all_studios_and_practices_with_fallback_catalog(): void
    {
        $response = $this->get(route('services.index'));

        $response->assertOk();
        $response->assertSee('Engineering &amp; Growth Services', false);
        $response->assertSee('Tech Development Studio');
        $response->assertSee('Digital Marketing Studio');
        $response->assertSee(route('services.seo'), false);
        $response->assertSee(route('webpages.show', ['section' => 'services', 'slug' => 'web-development']), false);
        $response->assertSee(route('webpages.show', ['section' => 'services', 'slug' => 'whatsapp-integration']), false);
        $response->assertSee(route('webpages.show', ['section' => 'services', 'slug' => 'orm-services']), false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('CollectionPage', false);
    }

    public function test_services_index_links_in_navigation_and_enriches_from_database(): void
    {
        Service::create([
            'page_section' => 'services',
            'slug' => 'web-development',
            'title' => 'Enterprise Web Platforms',
            'meta_description' => 'Fast enterprise web development.',
        ]);

        Industry::create([
            'name' => 'Manufacturing',
            'slug' => 'manufacturing',
            'icon' => 'fa-solid fa-industry',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('services.index'));

        $response->assertOk();
        $response->assertSee('href="' . route('services.index') . '" class="nav-link dropdown-toggle"', false);
        $response->assertSee('href="' . route('services.index') . '"', false);
        $response->assertSee(route('industries.show', ['slug' => 'manufacturing']), false);
        $response->assertSee('Manufacturing');
    }
}
