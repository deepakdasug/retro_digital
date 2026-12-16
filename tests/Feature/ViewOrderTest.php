<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ViewOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_blog_and_faq_forms_create_and_update_view_order(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        foreach ([
            ['admin.blog', BlogPost::class, 'blog_posts', ['title' => 'Ordered article', 'excerpt' => 'Summary.', 'content' => '<p>Content</p>']],
            ['admin.faqs', Faq::class, 'faqs', ['question' => 'Ordered question?', 'answer' => 'Answer.']],
        ] as [$route, $model, $table, $payload]) {
            $this->get(route($route.'.create'))->assertOk()
                ->assertSee('name="view_order"', false)->assertDontSee('name="sort_order"', false);

            $this->post(route($route.'.store'), $payload + ['view_order' => 8])->assertSessionHasNoErrors();
            $record = $model::latest('id')->firstOrFail();
            $this->assertSame(1, $record->view_order);
            $this->post(route($route.'.store'), $payload)->assertSessionHasNoErrors();
            $this->get(route($route.'.edit', $record))->assertOk()->assertSee('name="view_order"', false);
            $this->put(route($route.'.update', $record), $payload + ['view_order' => 2])->assertSessionHasNoErrors();
            $this->assertDatabaseHas($table, ['id' => $record->id, 'view_order' => 2]);

            foreach ([-1, 'invalid', 1.5, 2147483648] as $invalid) {
                $this->put(route($route.'.update', $record), $payload + ['view_order' => $invalid])
                    ->assertSessionHasErrors('view_order');
            }
            $this->assertSame(2, $record->fresh()->view_order);
        }
    }

    public function test_public_sections_use_view_order_before_publication_date(): void
    {
        foreach ([
            ['Last priority article', 0, now()],
            ['Second priority article', 1, now()->subDays(2)],
            ['Third priority article', 2, now()->subDay()],
            ['First priority article', 1, now()->subDays(10)],
        ] as [$title, $order, $publishedAt]) {
            BlogPost::create([
                'title' => $title, 'slug' => str($title)->slug()->toString(),
                'excerpt' => 'Summary.', 'author_name' => 'Author', 'author_designation' => 'Editor',
                'render_page_slug' => 'home', 'view_order' => $order,
                'is_published' => true, 'published_at' => $publishedAt,
            ]);
        }
        foreach ([['Last priority question?', 20], ['First priority question?', 1], ['Second priority question?', 2]] as [$question, $order]) {
            Faq::create([
                'question' => $question, 'answer' => 'Answer.', 'render_page_slug' => 'home',
                'view_order' => $order, 'is_published' => true,
            ]);
        }

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['First priority article', 'Second priority article', 'Third priority article'])
            ->assertDontSee('Last priority article')
            ->assertSeeInOrder(['First priority question?', 'Second priority question?', 'Last priority question?']);
    }

    public function test_assigning_position_one_replaces_the_previous_first_record(): void
    {
        $first = Faq::create(['question' => 'First?', 'answer' => 'Answer', 'view_order' => 1]);
        $second = Faq::create(['question' => 'Second?', 'answer' => 'Answer', 'view_order' => 1]);
        $this->assertSame([$second->id, $first->id], Faq::ordered()->pluck('id')->all());
        $this->assertSame(2, $first->fresh()->view_order);

        foreach (['Older article', 'Newer article', 'Newest article'] as $title) {
            BlogPost::create([
                'title' => $title, 'slug' => str($title)->slug()->toString(),
                'excerpt' => 'Summary', 'author_name' => 'Author', 'author_designation' => 'Editor',
                'render_page_slug' => 'home', 'view_order' => 1,
                'is_published' => true, 'published_at' => '2026-12-01 10:00:00',
            ]);
        }
        $this->get('/')->assertOk()->assertSeeInOrder(['Newest article', 'Newer article', 'Older article']);
    }

    public function test_rename_migration_preserves_existing_order_values_and_indexes(): void
    {
        $industry = Industry::create(['name' => 'Ordered industry', 'slug' => 'ordered-industry', 'view_order' => 7]);
        $service = Service::create(['title' => 'Service', 'slug' => 'ordered-service', 'page_section' => 'services']);
        $industry->sections()->create(['section_type' => 'faq', 'view_order' => 9, 'content' => []]);
        $service->sections()->create(['section_type' => 'faq', 'view_order' => 11, 'content' => []]);
        Faq::create(['question' => 'Question?', 'answer' => 'Answer', 'view_order' => 13]);

        $before = [];
        foreach (['faqs', 'industries', 'industry_sections', 'services_sections'] as $table) {
            $before[$table] = DB::table($table)->orderBy('id')->pluck('view_order', 'id')->all();
        }
        $migration = require database_path('migrations/2026_12_11_000008_rename_sort_order_to_view_order_and_add_blog_view_order.php');
        $migration->down();
        foreach ($before as $table => $values) {
            $this->assertSame($values, DB::table($table)->orderBy('id')->pluck('sort_order', 'id')->all());
        }
        $migration->up();
        foreach ($before as $table => $values) {
            $this->assertFalse(Schema::hasColumn($table, 'sort_order'));
            $this->assertSame($values, DB::table($table)->orderBy('id')->pluck('view_order', 'id')->all());
        }
        $this->assertTrue(Schema::hasColumn('blog_posts', 'view_order'));
        $this->assertTrue(Schema::hasIndex('services_sections', 'services_sections_service_id_view_order_index'));
        $this->assertTrue(Schema::hasIndex('industry_sections', 'industry_sections_industry_id_view_order_index'));
    }
}
