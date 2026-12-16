<?php

namespace Tests\Feature;

use App\Models\Slug;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlugAutocompleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_requires_an_authenticated_admin(): void
    {
        $this->getJson(route('admin.slugs.index', ['q' => 'co']))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->getJson(route('admin.slugs.index', ['q' => 'co']))
            ->assertForbidden();
    }

    public function test_search_requires_two_characters_and_returns_sorted_prefix_matches_only(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Slug::create(['slug' => 'test-contact', 'category' => 'page']);

        foreach (['', 'c', ' c '] as $query) {
            $this->getJson(route('admin.slugs.index', ['q' => $query]))->assertExactJson([]);
        }
        $this->getJson(route('admin.slugs.index', ['q' => ' co ']))
            ->assertExactJson(['contact']);
        $this->getJson(route('admin.slugs.index', ['q' => 'no-matches']))->assertExactJson([]);
        $this->getJson(route('admin.slugs.index', ['q' => str_repeat('a', 256)]))
            ->assertUnprocessable();
    }

    public function test_search_limits_results_and_escapes_sql_wildcards(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        for ($index = 0; $index < 30; $index++) {
            Slug::create(['slug' => sprintf('matching-%02d', $index), 'category' => 'page']);
        }
        $this->getJson(route('admin.slugs.index', ['q' => 'matching']))
            ->assertOk()
            ->assertJsonCount(20)
            ->assertJsonPath('0', 'matching-00')
            ->assertJsonPath('19', 'matching-19');

        foreach (['ma%', 'ma_', 'ma!'] as $query) {
            $this->getJson(route('admin.slugs.index', ['q' => $query]))->assertExactJson([]);
        }
        Slug::create(['slug' => 'ma_literal', 'category' => 'page']);
        $this->getJson(route('admin.slugs.index', ['q' => 'ma_']))->assertExactJson(['ma_literal']);
    }

    public function test_forms_do_not_embed_the_slug_list(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Slug::create(['slug' => 'not-embedded-in-form', 'category' => 'page']);

        foreach (['admin.blog.create', 'admin.faqs.create'] as $route) {
            $this->get(route($route))
                ->assertOk()
                ->assertSee('data-search-url=', false)
                ->assertSee(route('admin.slugs.index'), false)
                ->assertDontSee('data-slugs=', false)
                ->assertDontSee('not-embedded-in-form');
        }
    }
}
