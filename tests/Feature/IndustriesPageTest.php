<?php

namespace Tests\Feature;

use App\Models\Industry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndustriesPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_industries_index_renders_all_clusters_and_redirects_from_legacy_path(): void
    {
        $redirectResponse = $this->get('/industries');
        $redirectResponse->assertRedirect('/who-we-serve');

        $response = $this->get(route('industries.index'));

        $response->assertOk();
        $response->assertSee('Sector-Native Software &amp; Growth', false);
        $response->assertSee('Commerce, Lifestyle &amp; Media', false);
        $response->assertSee('Industrial, Property &amp; Logistics', false);
        $response->assertSee('Healthcare, Finance &amp; Learning', false);
        $response->assertSee(route('industries.show', ['slug' => 'ecommerce-multivendor']), false);
        $response->assertSee(route('industries.show', ['slug' => 'manufacturing']), false);
        $response->assertSee(route('industries.show', ['slug' => 'finance-and-insurance']), false);
        $response->assertSee('href="' . route('industries.index') . '" class="nav-link dropdown-toggle"', false);
        $response->assertSee('application/ld+json', false);
        $response->assertSee('CollectionPage', false);
    }

    public function test_industries_index_enriches_from_database_and_includes_custom_industries(): void
    {
        Industry::create([
            'name' => 'Manufacturing',
            'slug' => 'manufacturing',
            'icon' => 'fa-solid fa-industry',
            'hero_title' => 'Custom DB Manufacturing Headline',
            'short_description' => 'DB-driven manufacturing summary.',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        Industry::create([
            'name' => 'AgriTech Platforms',
            'slug' => 'agritech-platforms',
            'icon' => 'fa-solid fa-seedling',
            'hero_title' => 'Supply Chain Software for AgriTech',
            'short_description' => 'Farm-to-market digital workflows.',
            'is_published' => true,
            'sort_order' => 2,
        ]);

        $response = $this->get(route('industries.index'));

        $response->assertOk();
        $response->assertSee('Custom DB Manufacturing Headline');
        $response->assertSee('DB-driven manufacturing summary.');
        $response->assertSee('AgriTech Platforms');
        $response->assertSee(route('industries.show', ['slug' => 'agritech-platforms']), false);
    }
}
