<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AutomaticContentOrderingTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function record(string $model, ?string $slug = 'home', int $position = 0): Model
    {
        $number = ++$this->sequence;
        $content = $model === BlogPost::class
            ? ['title' => 'Article '.$number, 'slug' => 'article-'.$number, 'excerpt' => 'Summary', 'author_name' => 'Author', 'author_designation' => 'Editor']
            : ['question' => 'Question '.$number.'?', 'answer' => 'Answer'];

        return $model::create($content + [
            'render_page_slug' => $slug,
            'view_order' => $position,
            'is_published' => true,
        ]);
    }

    private function assertSequence(string $model, ?string $slug, array $records): void
    {
        $this->assertSame(
            array_map(fn (Model $record) => $record->id, $records),
            $model::where('render_page_slug', $slug)->orderBy('view_order')->pluck('id')->all()
        );
        $this->assertSame(
            $records ? range(1, count($records)) : [],
            $model::where('render_page_slug', $slug)->orderBy('view_order')->pluck('view_order')->all()
        );
    }

    public function test_repeatedly_assigning_position_one_updates_every_affected_database_row(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $c = $this->record($model);
            $d = $this->record($model);
            $this->assertSequence($model, 'home', [$a, $b, $c, $d]);

            $c->update(['view_order' => 1]);
            $this->assertSequence($model, 'home', [$c, $a, $b, $d]);
            $d->update(['view_order' => 1]);
            $this->assertSequence($model, 'home', [$d, $c, $a, $b]);
            // This model still thinks its old position was 1; use the locked DB value.
            $c->update(['view_order' => 1]);
            $this->assertSequence($model, 'home', [$c, $d, $a, $b]);
            $this->assertSame(2, $d->fresh()->view_order);
            $this->assertSame(3, $a->fresh()->view_order);
            $this->assertSame(4, $b->fresh()->view_order);
        }
    }

    public function test_moving_up_down_and_editing_without_reordering_keeps_contiguous_positions(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $c = $this->record($model);
            $d = $this->record($model);
            $a->update(['view_order' => 4]);
            $this->assertSequence($model, 'home', [$b, $c, $d, $a]);
            $d->fresh()->update(['view_order' => 2]);
            $this->assertSequence($model, 'home', [$b, $d, $c, $a]);

            $a->fresh()->update($model === BlogPost::class ? ['excerpt' => 'Edited'] : ['answer' => 'Edited']);
            $this->assertSequence($model, 'home', [$b, $d, $c, $a]);
        }
    }

    public function test_inserting_at_a_position_shifts_others_and_zero_or_oversized_positions_append(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $first = $this->record($model, 'home', 1);
            $middle = $this->record($model, 'home', 2);
            $last = $this->record($model, 'home', 999);
            $this->assertSequence($model, 'home', [$first, $middle, $a, $b, $last]);
            $first->fresh()->update(['view_order' => 0]);
            $this->assertSequence($model, 'home', [$middle, $a, $b, $last, $first]);
        }
    }

    public function test_pages_and_content_types_have_independent_sequences_including_drafts(): void
    {
        $homeBlog = $this->record(BlogPost::class);
        $contactBlog = $this->record(BlogPost::class, 'contact');
        $homeFaq = $this->record(Faq::class);
        $contactFaq = $this->record(Faq::class, 'contact');
        $draft = $this->record(BlogPost::class);
        $draft->update(['is_published' => false]);
        $draft->update(['view_order' => 1]);
        $this->assertSequence(BlogPost::class, 'home', [$draft, $homeBlog]);
        $this->assertSequence(BlogPost::class, 'contact', [$contactBlog]);
        $this->assertSequence(Faq::class, 'home', [$homeFaq]);
        $this->assertSequence(Faq::class, 'contact', [$contactFaq]);
    }

    public function test_changing_page_closes_the_old_gap_and_inserts_in_the_new_sequence(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $c = $this->record($model);
            $x = $this->record($model, 'contact');
            $y = $this->record($model, 'contact');

            $b->update(['render_page_slug' => 'contact', 'view_order' => 1]);
            $this->assertSequence($model, 'home', [$a, $c]);
            $this->assertSequence($model, 'contact', [$b, $x, $y]);
            $b->update(['render_page_slug' => null, 'view_order' => 0]);
            $unassigned = $this->record($model, '');
            $this->assertSequence($model, null, [$b, $unassigned]);
            $this->assertSequence($model, 'contact', [$x, $y]);
        }
    }

    public function test_deleting_content_closes_gaps_and_restoring_a_faq_reinserts_it(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $c = $this->record($model);
            $b->delete();
            $this->assertSequence($model, 'home', [$a, $c]);
            if ($model === Faq::class) {
                $this->assertSoftDeleted($b);
                $b->restore();
                $this->assertSequence($model, 'home', [$a, $b, $c]);
                $b->delete();
                $b->forceDelete();
                $this->assertSequence($model, 'home', [$a, $c]);
            }
        }
    }

    public function test_cancelled_saves_and_failed_transactions_do_not_leave_shifted_positions(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $a = $this->record($model);
            $b = $this->record($model);
            $model::saving(function (Model $record) {
                if ($record->getAttribute('category') === 'cancel-ordering') {
                    return false;
                }
            });
            $this->assertFalse($b->update(['view_order' => 1, 'category' => 'cancel-ordering']));
            $this->assertSequence($model, 'home', [$a, $b]);

            DB::beginTransaction();
            $b->fresh()->update(['view_order' => 1]);
            $this->assertSequence($model, 'home', [$b, $a]);
            DB::rollBack();
            $this->assertSequence($model, 'home', [$a, $b]);
        }
    }

    public function test_admin_forms_persist_position_one_and_shift_siblings_for_both_content_types(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        foreach ([
            [BlogPost::class, 'admin.blog', ['title' => 'Moved article', 'excerpt' => 'Summary', 'content' => '<p>Content</p>']],
            [Faq::class, 'admin.faqs', ['question' => 'Moved question?', 'answer' => 'Answer']],
        ] as [$model, $route, $payload]) {
            $a = $this->record($model);
            $b = $this->record($model);
            $c = $this->record($model);
            $this->put(route($route.'.update', $c), $payload + ['render_page_slug' => 'home', 'view_order' => 1])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertSequence($model, 'home', [$c, $a, $b]);
            $this->delete(route($route.'.destroy', $c))->assertRedirect();
            $this->assertSequence($model, 'home', [$a, $b]);
        }
    }

    public function test_normalization_migration_fixes_legacy_duplicates_without_deleting_content(): void
    {
        foreach ([BlogPost::class, Faq::class] as $model) {
            $this->record($model);
            $this->record($model);
            $this->record($model, 'contact');
            DB::table((new $model)->getTable())->update(['view_order' => 0]);
        }
        $migration = require database_path('migrations/2026_12_12_000000_enable_automatic_content_ordering.php');
        $migration->down();
        $migration->up();

        foreach ([BlogPost::class, Faq::class] as $model) {
            $this->assertSame([1, 2], $model::where('render_page_slug', 'home')->orderBy('view_order')->pluck('view_order')->all());
            $this->assertSame([1], $model::where('render_page_slug', 'contact')->pluck('view_order')->all());
            $this->assertSame(3, $model::count());
        }
    }
}
