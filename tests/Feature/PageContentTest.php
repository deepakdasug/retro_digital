<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageContentTest extends TestCase
{
    use RefreshDatabase;

    private function content(string $target, string $label, bool $published = true): void
    {
        for ($index = 0; $index < 3; $index++) {
            BlogPost::create([
                'title' => $label.' article',
                'slug' => str($label)->slug()->toString().($index ? '-'.$index : ''),
                'render_page_slug' => $target,
                'excerpt' => $label.' summary',
                'author_name' => 'Author',
                'author_designation' => 'Editor',
                'is_published' => $published,
                'published_at' => now(),
            ]);
        }
        for ($index = 0; $index < 5; $index++) {
            Faq::create([
                'question' => $label.' question?',
                'answer' => $label.' answer',
                'render_page_slug' => $target,
                'is_published' => $published,
            ]);
        }
    }

    public function test_home_shows_only_matching_published_database_content(): void
    {
        $this->content('home', 'Home matching');
        $this->content('contact', 'Wrong page');
        $this->content('home', 'Unpublished', false);
        $this->content('', 'Unassigned');
        $deleted = Faq::create(['question' => 'Deleted question?', 'answer' => 'Answer', 'render_page_slug' => 'home', 'is_published' => true]);
        $deleted->delete();

        $this->get('/')
            ->assertOk()
            ->assertSee('Home matching article')
            ->assertSee('Home matching question?')
            ->assertDontSee('Wrong page article')
            ->assertDontSee('Wrong page question?')
            ->assertDontSee('Unpublished article')
            ->assertDontSee('Unpublished question?')
            ->assertDontSee('Unassigned article')
            ->assertDontSee('Unassigned question?')
            ->assertDontSee('Deleted question?')
            ->assertDontSee('What IT services does your company provide?');
    }

    public function test_future_webpages_and_all_shared_section_types_use_their_slug(): void
    {
        $page = Service::create(['title' => 'Future page', 'slug' => 'future-page', 'page_section' => 'others']);
        foreach (['home_blog', 'home_faq', 'faq', 'seo_faq'] as $index => $type) {
            $page->sections()->create([
                'section_type' => $type,
                'view_order' => $index,
                'is_active' => true,
                'content' => ['heading' => 'Database content', 'items' => [['title' => 'Old static article', 'question' => 'Old static question?', 'answer' => 'Old static answer']]],
            ]);
        }
        $this->content('future-page', 'Future matching');
        $this->content('home', 'Unrelated home');

        $this->get('/others/future-page')
            ->assertOk()
            ->assertSee('Future matching article')
            ->assertSee('Future matching question?')
            ->assertDontSee('Unrelated home article')
            ->assertDontSee('Unrelated home question?')
            ->assertDontSee('Old static article')
            ->assertDontSee('Old static question?');
    }

    public function test_industry_faqs_and_listing_pages_use_matching_targets(): void
    {
        Industry::create([
            'name' => 'Future industry', 'slug' => 'future-industry', 'is_published' => true,
            'faqs' => [['question' => 'Old industry question?', 'answer' => 'Old answer']],
        ]);
        $this->content('future-industry', 'Industry matching');
        $this->content('blog', 'Blog matching');
        $this->content('faqs', 'FAQ matching');
        $this->content('home', 'Home unrelated');

        $this->get('/who-we-serve/future-industry')
            ->assertOk()->assertSee('Industry matching question?')
            ->assertDontSee('Old industry question?')->assertDontSee('Home unrelated question?');
        $this->get('/blog')->assertOk()->assertSee('Blog matching article')->assertDontSee('Home unrelated article');
        $this->get('/faqs')->assertOk()->assertSee('FAQ matching question?')->assertDontSee('Home unrelated question?');
    }

    public function test_blog_detail_faqs_match_the_article_url_not_its_render_target(): void
    {
        $this->content('home', 'Article detail');
        $this->content('article-detail', 'Detail matching');
        $this->get('/blog/article-detail')
            ->assertOk()->assertSee('Detail matching question?')->assertDontSee('Article detail question?');
    }

    public function test_empty_sections_do_not_fall_back_to_other_pages_or_static_items(): void
    {
        $page = Service::create(['title' => 'Empty page', 'slug' => 'empty-page', 'page_section' => 'services']);
        foreach (['home_blog', 'faq'] as $index => $type) {
            $page->sections()->create([
                'section_type' => $type,
                'view_order' => $index,
                'is_active' => true,
                'content' => ['items' => [['title' => 'Static article', 'question' => 'Static question?', 'answer' => 'Static answer']]],
            ]);
        }
        $this->content('home', 'Unrelated content');

        $this->get('/services/empty-page')
            ->assertOk()
            ->assertDontSee('Static article')
            ->assertDontSee('Static question?')
            ->assertDontSee('Unrelated content article')
            ->assertDontSee('Unrelated content question?')
            ->assertDontSee('"@type": "FAQPage"', false);
    }

    public function test_blogs_require_three_records_but_one_matching_published_faq_is_enough(): void
    {
        $page = Service::create(['title' => 'Threshold page', 'slug' => 'threshold-page', 'page_section' => 'others']);
        foreach (['home_blog', 'home_faq', 'faq', 'seo_faq'] as $index => $type) {
            $page->sections()->create([
                'section_type' => $type, 'view_order' => $index, 'is_active' => true,
                'content' => ['heading' => 'Threshold section '.$type],
            ]);
        }

        foreach (['home' => '/', 'threshold-page' => '/others/threshold-page'] as $target => $url) {
            $this->content($target, $target.' threshold');
            $post = BlogPost::where('render_page_slug', $target)->firstOrFail();
            $faqs = Faq::where('render_page_slug', $target)->get();
            $faq = $faqs->first();
            foreach ($faqs->skip(1) as $otherFaq) {
                $otherFaq->update(['is_published' => false]);
            }
            $post->update(['is_published' => false]);
            $faq->update(['is_published' => false]);

            $response = $this->get($url)->assertOk();
            $response->assertDontSee('class="home-blog-section', false)
                ->assertDontSee('class="faq-section-home', false)
                ->assertDontSee('class="seo-section seo-section-soft"', false)
                ->assertDontSee('class="seo-lp seo-lp-faq', false)
                ->assertDontSee('"@type": "FAQPage"', false);

            $post->update(['is_published' => true]);
            $faq->update(['is_published' => true]);
            $response = $this->get($url)->assertOk()
                ->assertSee('class="home-blog-section', false)
                ->assertSee('class="faq-section-home', false);
            if ($target !== 'home') {
                $response->assertSee('Threshold section faq')
                    ->assertSee('Threshold section seo_faq')
                    ->assertSee('"@type": "FAQPage"', false);
            }
        }
    }
}
