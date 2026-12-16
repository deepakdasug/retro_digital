<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use Database\Seeders\ResetPageDemoContentSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ResetPageDemoContentTest extends TestCase
{
    use RefreshDatabase;

    private function oldArticle(): BlogPost
    {
        return BlogPost::create([
            'title' => 'Old article', 'slug' => 'old-article', 'render_page_slug' => 'home',
            'excerpt' => 'Old summary', 'author_name' => 'Author', 'author_designation' => 'Editor',
            'image_path' => 'blog_images/retained-image.jpg',
        ]);
    }

    public function test_reset_backs_up_old_content_and_creates_three_home_articles_and_five_faqs_per_page(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('blog_images/retained-image.jpg', 'original image');
        $oldPost = $this->oldArticle();
        $oldFaq = Faq::create(['question' => 'Old question?', 'answer' => 'Old answer', 'render_page_slug' => 'old-article']);
        $oldFaq->delete();
        $service = Service::create(['title' => 'API Development', 'slug' => 'api-development', 'page_section' => 'services']);
        $section = $service->sections()->create(['section_type' => 'faq', 'view_order' => 1, 'content' => ['heading' => 'Preserved section']]);
        $custom = Service::create(['title' => 'Custom public page', 'slug' => 'custom-public-page', 'page_section' => 'others']);
        $industry = Industry::create(['name' => 'Manufacturing', 'slug' => 'manufacturing', 'is_published' => true]);
        Industry::create(['name' => 'Unpublished industry', 'slug' => 'unpublished-industry', 'is_published' => false]);

        $this->seed(ResetPageDemoContentSeeder::class);

        $this->assertDatabaseCount('blog_posts', 3);
        $this->assertSame(3, BlogPost::where('render_page_slug', 'home')->where('is_published', true)->count());
        $this->assertSame([1, 2, 3], BlogPost::orderBy('view_order')->pluck('view_order')->all());
        // 10 static pages + 2 service/custom pages + 1 published industry + 3 articles.
        $this->assertDatabaseCount('faqs', 16 * 5);
        $this->assertSame(0, Faq::onlyTrashed()->count());
        $this->assertDatabaseMissing('blog_posts', ['id' => $oldPost->id]);
        $this->assertDatabaseMissing('faqs', ['id' => $oldFaq->id]);
        $this->assertDatabaseMissing('slugs', ['slug' => 'old-article']);
        $this->assertDatabaseHas('slugs', ['slug' => 'faqs', 'category' => 'faq']);
        $this->assertDatabaseHas('slugs', ['slug' => 'api-development', 'category' => 'service']);

        foreach (Faq::select('render_page_slug')->distinct()->pluck('render_page_slug') as $slug) {
            $this->assertSame([1, 2, 3, 4, 5], Faq::where('render_page_slug', $slug)->orderBy('view_order')->pluck('view_order')->all());
            $this->assertSame(5, Faq::published()->where('render_page_slug', $slug)->count());
        }
        $this->assertDatabaseMissing('faqs', ['render_page_slug' => 'contact-us']);
        $this->assertDatabaseMissing('faqs', ['render_page_slug' => 'industries']);
        $this->assertDatabaseMissing('faqs', ['render_page_slug' => 'unpublished-industry']);
        $this->assertModelExists($service);
        $this->assertModelExists($custom);
        $this->assertModelExists($industry);
        $this->assertModelExists($section);
        $this->assertSame('Preserved section', $section->fresh()->content['heading']);
        Storage::disk('public')->assertExists('blog_images/retained-image.jpg');

        $backups = Storage::disk('local')->files('content-backups');
        $this->assertCount(1, $backups);
        $backup = json_decode(Storage::disk('local')->get($backups[0]), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('old-article', $backup['blog_posts'][0]['slug']);
        $this->assertSame('Old question?', $backup['faqs'][0]['question']);
        $this->assertNotNull($backup['faqs'][0]['deleted_at']);

        $this->assertTrue(Faq::where('render_page_slug', 'api-development')->where('answer', 'like', '%authentication%')->exists());
        $this->assertTrue(Faq::where('render_page_slug', 'manufacturing')->where('answer', 'like', '%Production planning%')->exists());
        $response = $this->get('/')->assertOk();
        foreach (BlogPost::all() as $post) {
            $response->assertSee($post->title);
            $this->assertSame(5, $post->faqs()->count());
            $this->get(route('blog.show', $post->slug))->assertOk()->assertSee($post->faqs()->first()->question);
        }
    }

    public function test_repeating_the_explicit_reset_does_not_duplicate_content(): void
    {
        Storage::fake('local');
        $this->seed(ResetPageDemoContentSeeder::class);
        $this->seed(ResetPageDemoContentSeeder::class);

        $this->assertDatabaseCount('blog_posts', 3);
        $this->assertDatabaseCount('faqs', 13 * 5);
        $this->assertCount(2, Storage::disk('local')->files('content-backups'));
    }

    public function test_failed_backup_prevents_content_deletion(): void
    {
        $post = $this->oldArticle();
        $faq = Faq::create(['question' => 'Keep this?', 'answer' => 'Yes']);
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        try {
            $this->seed(ResetPageDemoContentSeeder::class);
            $this->fail('The reset must stop when the backup fails.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('backup failed', $exception->getMessage());
        }
        $this->assertModelExists($post);
        $this->assertModelExists($faq);
        $this->assertDatabaseCount('blog_posts', 1);
        $this->assertDatabaseCount('faqs', 1);
    }

    public function test_failed_population_rolls_back_the_content_reset(): void
    {
        Storage::fake('local');
        $post = $this->oldArticle();
        $faq = Faq::create(['question' => 'Keep existing FAQ?', 'answer' => 'Yes', 'render_page_slug' => 'home']);
        $slugs = DB::table('slugs')->orderBy('id')->get()->toJson();
        Faq::creating(function (Faq $record): void {
            if ($record->render_page_slug === 'contact') {
                throw new RuntimeException('Simulated population failure');
            }
        });

        try {
            $this->seed(ResetPageDemoContentSeeder::class);
            $this->fail('The reset must roll back when new content cannot be saved.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated population failure', $exception->getMessage());
        }
        $this->assertModelExists($post);
        $this->assertModelExists($faq);
        $this->assertDatabaseCount('blog_posts', 1);
        $this->assertDatabaseCount('faqs', 1);
        $this->assertSame($slugs, DB::table('slugs')->orderBy('id')->get()->toJson());
    }
}
