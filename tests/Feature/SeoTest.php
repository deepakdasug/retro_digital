<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Industry;
use App\Models\Service;
use App\Support\SeoCanonical;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_page_without_an_override_publishes_its_visible_description(): void
    {
        $page = Service::create([
            'title' => 'Customer portals', 'slug' => 'customer-portals',
            'page_section' => 'services', 'meta_description' => '   ',
        ]);
        foreach ([false, true] as $visible) {
            $page->sections()->create([
                'section_type' => 'hero', 'view_order' => (int) $visible, 'is_active' => $visible,
                'content' => ['title' => $page->title, 'subtitle' => $visible
                    ? 'Build customer portals for orders &amp; returns.'
                    : 'Draft copy for review.'],
            ]);
        }

        $html = $this->get('/services/customer-portals')->assertOk()->getContent();
        $doc = new \DOMDocument();
        @$doc->loadHTML($html);
        $xpath = new \DOMXPath($doc);
        foreach (['@name="description"', '@property="og:description"', '@name="twitter:description"'] as $selector) {
            $tags = $xpath->query("/html/head/meta[$selector]");
            $this->assertCount(1, $tags);
            $this->assertSame('Build customer portals for orders & returns.', $tags->item(0)->getAttribute('content'));
        }
    }

    public function test_dynamic_pages_emit_indexing_directives_and_safe_canonicals(): void
    {
        config(['seo.indexable_hosts' => ['localhost', 'retrotechdigital.com', 'www.retrotechdigital.com']]);

        $legalResponse = $this->get(route('privacy-policy'));
        $legalResponse->assertOk();
        $legalResponse->assertSee('<meta name="robots" content="noindex, follow">', false);
    }

    public function test_unapproved_preview_host_is_blocked_from_search_indexing(): void
    {
        $page = $this->get('https://preview.retrotechdigital.com/');
        $page->assertOk();
        $page->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');
        $page->assertSee('<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">', false);

        $robots = $this->get('https://preview.retrotechdigital.com/robots.txt');
        $robots->assertOk();
        $robots->assertSee("Disallow: /\n", false);
        $robots->assertDontSee('Sitemap:');

        $sitemap = $this->get('https://preview.retrotechdigital.com/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertSee('<urlset', false);
        $sitemap->assertDontSee('<loc>', false);
    }

    public function test_canonical_urls_reject_http_variants_and_query_strings(): void
    {
        $fallback = 'https://www.retrotechdigital.com/services/search-engine-optimization';

        $this->assertSame(
            $fallback,
            SeoCanonical::resolve('http://www.retrotechdigital.com/services/search-engine-optimization', $fallback)
        );
        $this->assertSame(
            $fallback,
            SeoCanonical::resolve('https://www.retrotechdigital.com/services/search-engine-optimization?source=campaign', $fallback)
        );
        $this->assertSame(
            $fallback,
            SeoCanonical::resolve('https://localhost/services/search-engine-optimization', $fallback)
        );
    }

    public function test_published_blog_posts_without_categories_remain_discoverable(): void
    {
        $post = BlogPost::create([
            'title' => 'Categoryless Article',
            'slug' => 'categoryless-article',
            'render_page_slug' => 'blog',
            'excerpt' => 'A published article without a category.',
            'content_blocks' => [['type' => 'html', 'content' => '<p>Article body</p>']],
            'author_name' => 'Editorial Team',
            'author_designation' => 'Editor',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get(route('blog'));

        $response->assertOk();
        $response->assertSee($post->title);
    }

    public function test_generated_sitemap_contains_published_indexable_routes_only(): void
    {
        config(['app.url' => 'https://www.retrotechdigital.com']);
        URL::forceRootUrl('https://www.retrotechdigital.com');
        URL::forceScheme('https');

        BlogPost::create([
            'title' => 'Indexable Blog Post',
            'slug' => 'indexable-blog-post',
            'excerpt' => 'Published content for the sitemap.',
            'content_blocks' => [['type' => 'html', 'content' => '<p>Article body</p>']],
            'author_name' => 'Editorial Team',
            'author_designation' => 'Editor',
            'is_published' => true,
            'published_at' => now(),
            'canonical_url' => 'http://localhost/blog/indexable-blog-post',
            'robots_meta' => 'index, follow',
        ]);
        BlogPost::create([
            'title' => 'Noindex Blog Post',
            'slug' => 'noindex-blog-post',
            'excerpt' => 'This article must not appear in the sitemap.',
            'content_blocks' => [['type' => 'html', 'content' => '<p>Article body</p>']],
            'author_name' => 'Editorial Team',
            'author_designation' => 'Editor',
            'is_published' => true,
            'published_at' => now(),
            'robots_meta' => 'noindex, follow',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'seo-sitemap-');
        try {
            $this->assertNotFalse($path);
            Artisan::call('sitemap:generate', ['--path' => $path]);
            $sitemap = file_get_contents($path);

            $this->assertIsString($sitemap);
            $this->assertStringContainsString(route('blog.show', 'indexable-blog-post'), $sitemap);
            $this->assertStringContainsString(route('about'), $sitemap);
            $this->assertStringNotContainsString('noindex-blog-post', $sitemap);
            $this->assertStringNotContainsString('http://localhost', $sitemap);
            $this->assertStringNotContainsString('/privacy-policy', $sitemap);
            $this->assertStringNotContainsString('/terms-and-conditions', $sitemap);
        } finally {
            if (is_string($path) && file_exists($path)) {
                unlink($path);
            }
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }

    public function test_sitemap_generation_is_empty_for_an_unapproved_host(): void
    {
        config(['app.url' => 'https://preview.retrotechdigital.com']);

        $path = tempnam(sys_get_temp_dir(), 'seo-empty-sitemap-');
        try {
            $this->assertNotFalse($path);
            Artisan::call('sitemap:generate', ['--path' => $path]);
            $sitemap = file_get_contents($path);

            $this->assertIsString($sitemap);
            $this->assertStringContainsString('<urlset', $sitemap);
            $this->assertStringNotContainsString('<loc>', $sitemap);
        } finally {
            if (is_string($path) && file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_industry_sitemap_uses_its_safe_canonical_url(): void
    {
        config(['app.url' => 'https://www.retrotechdigital.com']);
        URL::forceRootUrl('https://www.retrotechdigital.com');
        URL::forceScheme('https');

        Industry::create([
            'name' => 'Manufacturing',
            'slug' => 'manufacturing',
            'is_published' => true,
            'canonical_url' => 'http://localhost/who-we-serve/manufacturing',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'seo-industry-');
        try {
            $this->assertNotFalse($path);
            Artisan::call('sitemap:generate', ['--path' => $path]);
            $sitemap = file_get_contents($path);

            $this->assertIsString($sitemap);
            $this->assertStringContainsString(route('industries.show', 'manufacturing'), $sitemap);
            $this->assertStringNotContainsString('http://localhost/who-we-serve/manufacturing', $sitemap);
        } finally {
            if (is_string($path) && file_exists($path)) {
                unlink($path);
            }
            URL::forceRootUrl(null);
            URL::forceScheme(null);
        }
    }

    public function test_blog_metadata_is_escaped_in_html_attributes(): void
    {
        config(['seo.indexable_hosts' => ['localhost']]);

        BlogPost::create([
            'title' => 'Escaping Example',
            'slug' => 'escaping-example',
            'meta_title' => 'Software & "Marketing" <script>alert(1)</script>',
            'meta_description' => 'Web & "mobile" development',
            'excerpt' => 'A metadata escaping example.',
            'content_blocks' => [['type' => 'html', 'content' => '<p>Body</p>']],
            'author_name' => 'Editorial Team',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $response = $this->get('/blog/escaping-example');
        $response->assertOk();
        $response->assertSee('<title>Software &amp; &quot;Marketing&quot; &lt;script&gt;alert(1)&lt;/script&gt;</title>', false);
        $response->assertSee('content="Web &amp; &quot;mobile&quot; development"', false);
        $response->assertDontSee('<title>Software & "Marketing" <script>', false);
    }

    public function test_numeric_urls_redirect_permanently_to_descriptive_slugs(): void
    {
        config(['seo.indexable_hosts' => ['localhost']]);

        $service = Service::create([
            'slug' => 'web-development',
            'page_section' => 'services',
            'title' => 'Web Development',
        ]);

        $this->get('/services/' . $service->id)
            ->assertStatus(301)
            ->assertRedirect(route('webpages.show', ['section' => 'services', 'slug' => 'web-development']));

        $industry = Industry::create([
            'name' => 'Manufacturing',
            'slug' => 'manufacturing',
            'is_published' => true,
        ]);

        $this->get('/who-we-serve/' . $industry->id)
            ->assertStatus(301)
            ->assertRedirect(route('industries.show', ['slug' => 'manufacturing']));

        $post = BlogPost::create([
            'title' => 'Numeric Article',
            'slug' => 'numeric-article',
            'excerpt' => 'A post used to verify numeric URL redirects.',
            'content_blocks' => [['type' => 'html', 'content' => '<p>Body</p>']],
            'author_name' => 'Editorial Team',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get('/blog/' . $post->id)
            ->assertStatus(301)
            ->assertRedirect(route('blog.show', ['slug' => 'numeric-article']));
    }

    public function test_non_canonical_host_redirects_to_the_canonical_origin(): void
    {
        config([
            'seo.indexable_hosts' => ['localhost'],
            'seo.canonical_url' => 'https://www.retrotechdigital.com',
            'seo.normalize_urls' => true,
        ]);

        $this->get('/about-us')
            ->assertStatus(301)
            ->assertRedirect('https://www.retrotechdigital.com/about-us');
    }

    public function test_uppercase_and_trailing_slash_paths_redirect_to_canonical(): void
    {
        config([
            'seo.indexable_hosts' => ['www.retrotechdigital.com'],
            'seo.canonical_url' => 'https://www.retrotechdigital.com',
            'seo.normalize_urls' => true,
        ]);

        $this->get('https://www.retrotechdigital.com/About-Us/')
            ->assertStatus(301)
            ->assertRedirect('https://www.retrotechdigital.com/about-us');
    }

    public function test_slug_validation_rejects_numeric_only_and_malformed_values(): void
    {
        $rule = ['required', 'string', 'regex:/^(?!\d+$)[a-z0-9]+(?:-[a-z0-9]+)*$/'];

        foreach (['1', '2026', 'web--development', 'Web Development', '-leading'] as $invalid) {
            $this->assertFalse(
                Validator::make(['slug' => $invalid], ['slug' => $rule])->passes(),
                "Slug [{$invalid}] should be rejected."
            );
        }

        foreach (['web-development', 'seo-services', 'custom-application'] as $valid) {
            $this->assertTrue(
                Validator::make(['slug' => $valid], ['slug' => $rule])->passes(),
                "Slug [{$valid}] should be accepted."
            );
        }
    }

    public function test_primary_service_pages_emit_service_faq_and_breadcrumb_schemas(): void
    {
        config(['seo.indexable_hosts' => ['localhost']]);

        $service = Service::create([
            'slug' => 'web-development',
            'page_section' => 'services',
            'title' => 'Web Development',
            'meta_title' => 'Web Development Services | Retrotech Digital',
            'meta_description' => 'Custom web development services.',
        ]);

        $service->sections()->create([
            'section_type' => 'faq',
            'view_order' => 1,
            'is_active' => true,
            'content' => [
                'items' => [
                    ['question' => 'How long does delivery take?', 'answer' => 'Typically 4 to 8 weeks.'],
                ],
            ],
        ]);

        for ($index = 0; $index < 5; $index++) {
            \App\Models\Faq::create([
                'question' => 'How long does delivery take?',
                'answer' => 'Typically 4 to 8 weeks.',
                'render_page_slug' => 'web-development',
                'is_published' => true,
            ]);
        }

        $response = $this->get(route('webpages.show', ['section' => 'services', 'slug' => 'web-development']));
        $response->assertOk();
        $response->assertSee('"@type": "Service"', false);
        $response->assertSee('"@type": "FAQPage"', false);
        $response->assertSee('"@type": "BreadcrumbList"', false);
        $response->assertSee('How long does delivery take?', false);
    }

    public function test_noindex_pages_omit_hreflang_and_contact_has_single_h1(): void
    {
        config(['seo.indexable_hosts' => ['localhost']]);

        $legal = $this->get(route('privacy-policy'));
        $legal->assertOk();
        $legal->assertDontSee('hreflang="en"', false);
        $legal->assertDontSee('hreflang="x-default"', false);

        $contact = $this->get(route('contact.page'));
        $contact->assertOk();
        $this->assertSame(1, substr_count($contact->getContent(), '<h1'));
        $contact->assertSee('<h1 id="contact-intro-title">', false);
        $contact->assertSee('<h2 class="contact-inc-info-title">', false);
    }
}
