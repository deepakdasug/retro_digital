<?php

namespace Tests\Feature;

use App\Models\Industry;
use App\Models\IndustrySection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndustrySectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_preview_and_remove_reusable_industry_sections(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $industry = Industry::create([
            'name' => 'Healthcare',
            'slug' => 'healthcare',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $this->get(route('admin.industries.editor', $industry))
            ->assertOk()
            ->assertSee('Add a section')
            ->assertSee('Choose a reusable section layout');

        $this->get(route('admin.industries.sections.preview', [
            'industry' => $industry,
            'type' => 'rich_text',
        ]))
            ->assertOk()
            ->assertJsonPath('name', 'Rich Text Block');

        $this->post(route('admin.industries.sections.store', $industry), [
            'section_type' => 'rich_text',
            'sort_order' => 1,
            'content' => [
                'eyebrow' => 'Industry insight',
                'heading' => 'Technology for healthcare teams',
                'body' => 'Added content for healthcare businesses.',
            ],
        ])->assertRedirect(route('admin.industries.editor', $industry));

        $section = IndustrySection::firstOrFail();
        $this->assertSame('rich_text', $section->section_type);
        $this->assertSame('Technology for healthcare teams', $section->content['heading']);

        $this->get(route('industries.show', ['slug' => $industry->slug]))
            ->assertOk()
            ->assertSee('Technology for healthcare teams')
            ->assertSee('Added content for healthcare businesses.');

        $this->delete(route('admin.industries.sections.destroy', [$industry, $section]))
            ->assertRedirect(route('admin.industries.editor', $industry));

        $this->assertDatabaseMissing('industry_sections', ['id' => $section->id]);
    }

    public function test_admin_can_edit_reorder_and_hide_an_added_industry_section(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $industry = Industry::create([
            'name' => 'Healthcare',
            'slug' => 'healthcare',
            'is_published' => true,
            'sort_order' => 1,
        ]);

        $first = $industry->sections()->create([
            'section_type' => 'rich_text',
            'content' => ['heading' => 'First section', 'body' => 'Original copy'],
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $second = $industry->sections()->create([
            'section_type' => 'rich_text',
            'content' => ['heading' => 'Second section', 'body' => 'More copy'],
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $this->get(route('admin.industries.editor', $industry))
            ->assertOk()
            ->assertSee('Edit this section')
            ->assertSee('Save section');

        $this->from(route('admin.industries.editor', $industry))
            ->put(route('admin.industries.sections.update', [$industry, $first]), [
                'editing_section_id' => $first->id,
                'sort_order' => 0,
                'content' => ['heading' => 'Keep this text after validation'],
            ])
            ->assertSessionHasErrors('sort_order');

        $this->get(route('admin.industries.editor', $industry))
            ->assertOk()
            ->assertSee('Keep this text after validation')
            ->assertDontSee('The section could not be added.');

        $this->put(route('admin.industries.sections.update', [$industry, $first]), [
            'editing_section_id' => $first->id,
            'sort_order' => 2,
            'is_active' => '0',
            'content' => [
                'eyebrow' => '',
                'heading' => 'Updated healthcare section',
                'body' => 'Updated section copy.',
            ],
        ])->assertRedirect(route('admin.industries.editor', $industry));

        $this->assertDatabaseHas('industry_sections', [
            'id' => $first->id,
            'sort_order' => 2,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('industry_sections', [
            'id' => $second->id,
            'sort_order' => 1,
        ]);
        $this->assertSame('Updated healthcare section', $first->fresh()->content['heading']);

        $this->get(route('industries.show', ['slug' => $industry->slug]))
            ->assertOk()
            ->assertDontSee('Updated healthcare section')
            ->assertSee('Second section');
    }
}
