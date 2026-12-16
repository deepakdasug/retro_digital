<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Models\Slug;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SlugRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_slug_forms_register_created_and_updated_values(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        foreach ([
            ['admin.blog', 'admin.blog', BlogPost::class, 'slug', ['title' => 'Article', 'excerpt' => 'Summary.', 'content' => '<p>Content.</p>']],
            ['admin.blog', 'admin.blog', BlogPost::class, 'render_page_slug', ['title' => 'Rendered article', 'excerpt' => 'Summary.', 'content' => '<p>Content.</p>']],
            ['admin.faqs', 'admin.faqs', Faq::class, 'render_page_slug', ['question' => 'Question?', 'answer' => 'Answer.', 'category' => 'Support']],
            ['admin.webpages', 'admin.webpages', Service::class, 'slug', ['title' => 'Service', 'page_section' => 'services']],
            ['admin.industries', 'admin.industries', Industry::class, 'slug', ['name' => 'Industry']],
            ['admin.webpages', 'admin.industries', Industry::class, 'slug', ['title' => 'Industry via webpages', 'name' => 'Industry via webpages', 'page_section' => 'industries']],
        ] as $index => [$createRoute, $editRoute, $model, $field, $payload]) {
            $original = 'original-slug-'.$index;
            $updated = 'updated-slug-'.$index;

            $this->post(route($createRoute.'.store'), $payload + [$field => $original])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $record = $model::latest('id')->firstOrFail();
            $category = match ($model) {
                BlogPost::class => 'article',
                Faq::class => 'faq',
                Service::class => 'service',
                Industry::class => 'industry',
            };
            $this->assertDatabaseHas('slugs', ['slug' => $original, 'category' => $category]);

            $this->put(route($editRoute.'.update', $record), $payload + [$field => $updated])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $this->assertSame($updated, $record->fresh()->getAttribute($field));
            $this->assertDatabaseHas('slugs', ['slug' => $updated, 'category' => $category]);
            $this->assertDatabaseHas('slugs', ['slug' => $original]);
        }
    }

    public function test_registry_deduplicates_shared_slugs_and_ignores_blank_and_invalid_submissions(): void
    {
        $existingSlugs = Slug::pluck('slug');
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Service::create(['title' => 'Shared page', 'slug' => 'shared-page', 'page_section' => 'services']);

        $payload = ['question' => 'Question?', 'answer' => 'Answer.'];
        $this->post(route('admin.faqs.store'), $payload + ['render_page_slug' => 'shared-page'])
            ->assertSessionHasNoErrors();
        $faq = Faq::latest('id')->firstOrFail();
        $this->assertDatabaseHas('slugs', ['slug' => 'shared-page', 'category' => 'service']);
        $this->put(route('admin.faqs.update', $faq), $payload + ['render_page_slug' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($faq->fresh()->render_page_slug);

        $this->post(route('admin.faqs.store'), ['render_page_slug' => 'invalid-submission'])
            ->assertSessionHasErrors('question');
        $this->assertEqualsCanonicalizing(
            $existingSlugs->push('shared-page')->all(),
            Slug::pluck('slug')->all()
        );
    }

    public function test_page_category_follows_its_section_and_faq_references_preserve_page_categories(): void
    {
        $service = Service::create(['title' => 'Page', 'slug' => 'moving-page', 'page_section' => 'services']);
        $service->update(['page_section' => 'insights']);
        $this->assertDatabaseHas('slugs', ['slug' => 'moving-page', 'category' => 'insight']);

        Faq::create(['question' => 'Contact?', 'answer' => 'Answer.', 'render_page_slug' => 'contact']);
        $this->assertDatabaseHas('slugs', ['slug' => 'contact', 'category' => 'contact']);
    }

    public function test_category_migration_removes_content_slugs_and_preserves_shared_webpages(): void
    {
        $post = BlogPost::create([
            'title' => 'Article',
            'slug' => 'article-to-remove',
            'render_page_slug' => 'article-only-target',
            'excerpt' => 'Summary.',
            'author_name' => 'Author',
            'author_designation' => 'Editor',
        ]);
        $faq = Faq::create(['question' => 'Question?', 'answer' => 'Answer.', 'render_page_slug' => 'faq-only-target']);
        Faq::create(['question' => 'Shared?', 'answer' => 'Answer.', 'render_page_slug' => 'contact']);
        Service::create(['title' => 'Service', 'slug' => 'service-to-keep', 'page_section' => 'services']);
        Industry::create(['name' => 'Industry', 'slug' => 'industry-to-keep']);
        Slug::create(['slug' => 'complete-guide-enterprise-itad-2026', 'category' => 'article']);
        Slug::create(['slug' => 'unrelated-slug', 'category' => 'page']);

        $migration = require database_path('migrations/2026_12_11_000004_categorize_slugs_and_remove_article_and_faq_slugs.php');
        $migration->down();
        $migration->up();

        foreach (['article-to-remove', 'article-only-target', 'faq-only-target', 'complete-guide-enterprise-itad-2026'] as $slug) {
            $this->assertDatabaseMissing('slugs', ['slug' => $slug]);
        }
        foreach (['home' => 'home', 'contact' => 'contact', 'faqs' => 'faq', 'service-to-keep' => 'service', 'industry-to-keep' => 'industry', 'unrelated-slug' => 'page'] as $slug => $category) {
            $this->assertDatabaseHas('slugs', compact('slug', 'category'));
        }
        $this->assertModelExists($post);
        $this->assertModelExists($faq);

        // Editing an unrelated FAQ field must not reintroduce a removed slug.
        $faq->fresh()->update(['answer' => 'Updated answer.']);
        $this->assertDatabaseMissing('slugs', ['slug' => 'faq-only-target']);
    }

    public function test_migrations_archive_existing_slugs_and_clear_only_articles(): void
    {
        $post = BlogPost::create([
            'title' => 'Existing article',
            'slug' => 'existing-article',
            'render_page_slug' => 'article-target',
            'excerpt' => 'Summary.',
            'author_name' => 'Author',
            'author_designation' => 'Editor',
        ]);
        Service::create(['title' => 'Service', 'slug' => 'service-page', 'page_section' => 'services']);
        Industry::create(['name' => 'Industry', 'slug' => 'industry-page']);
        $faq = Faq::create(['question' => 'Question?', 'answer' => 'Answer.', 'render_page_slug' => 'faq-target']);
        $articleFaq = Faq::create([
            'question' => 'Article question?',
            'answer' => 'Article answer.',
            'model_type' => 'blog',
            'model_id' => $post->id,
            'render_page_slug' => 'article-target',
        ]);
        $articleColumns = Schema::getColumnListing('blog_posts');

        $registry = require database_path('migrations/2026_12_11_000001_create_slugs_table.php');
        $registry->down();
        $registry->up();
        $cleanup = require database_path('migrations/2026_12_11_000002_clear_existing_articles.php');
        $cleanup->up();

        $this->assertEqualsCanonicalizing(
            ['existing-article', 'article-target', 'service-page', 'industry-page', 'faq-target'],
            Slug::pluck('slug')->all()
        );
        $this->assertDatabaseCount('blog_posts', 0);
        $this->assertSame($articleColumns, Schema::getColumnListing('blog_posts'));
        $this->assertDatabaseCount('services', 1);
        $this->assertDatabaseCount('industries', 1);
        $this->assertNotSoftDeleted($faq);
        $this->assertSoftDeleted($articleFaq);

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.blog.create'))
            ->assertOk()
            ->assertSee('name="slug"', false);
    }
}
