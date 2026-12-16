<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RenderPageSlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_render_page_slug_can_be_created_updated_and_cleared(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        foreach ([
            ['admin.faqs', Faq::class, 'faqs', ['question' => 'Test question?', 'answer' => 'Test answer.']],
            ['admin.blog', BlogPost::class, 'blog_posts', ['title' => 'Test blog', 'excerpt' => 'Test excerpt.', 'content' => '<p>Test content.</p>']],
        ] as [$route, $model, $table, $payload]) {
            $this->get(route($route . '.create'))
                ->assertOk()
                ->assertSee('name="render_page_slug"', false);

            $this->post(route($route . '.store'), $payload + ['render_page_slug' => 'services'])
                ->assertSessionHasNoErrors()
                ->assertRedirect();

            $record = $model::latest('id')->firstOrFail();
            $this->assertSame('services', $record->render_page_slug);

            $this->get(route($route . '.edit', $record))
                ->assertOk()
                ->assertSee('value="services"', false);

            $this->put(route($route . '.update', $record), $payload + ['render_page_slug' => 'about-us'])
                ->assertSessionHasNoErrors()
                ->assertRedirect();
            $this->assertDatabaseHas($table, ['id' => $record->id, 'render_page_slug' => 'about-us']);

            $this->put(route($route . '.update', $record), $payload + ['render_page_slug' => ''])
                ->assertSessionHasNoErrors()
                ->assertRedirect();
            $this->assertNull($record->fresh()->render_page_slug);

            $this->post(route($route . '.store'), $payload + ['render_page_slug' => str_repeat('a', 256)])
                ->assertSessionHasErrors('render_page_slug');
        }
    }
}
