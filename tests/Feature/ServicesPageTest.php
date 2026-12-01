<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServicesPageTest extends TestCase
{
    use RefreshDatabase;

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
