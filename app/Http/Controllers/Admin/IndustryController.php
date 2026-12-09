<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesReusableSections;
use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\IndustrySection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IndustryController extends Controller
{
    use HandlesReusableSections;

    private const SECTION_IMAGE_FIELDS = ['hero_image', 'intro_image', 'spotlight_image'];

    public function index()
    {
        $industries = Industry::ordered()->orderBy('id')->paginate(10);

        return view('admin.web-pages.industries.index', compact('industries'));
    }

    public function create()
    {
        $industry = new Industry([
            'is_published' => true,
            'sort_order' => (Industry::max('sort_order') ?? 0) + 1,
        ]);

        return view('admin.web-pages.industries.settings', [
            'industry' => $industry,
            'isCreate' => true,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedSettings($request);
        $industry = Industry::create($data);

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Industry created. Edit its sections in the visual editor.');
    }

    public function edit(Industry $industry)
    {
        return view('admin.web-pages.industries.settings', [
            'industry' => $industry,
            'isCreate' => false,
        ]);
    }

    public function update(Request $request, Industry $industry)
    {
        $data = $this->validatedSettings($request, $industry);
        $industry->update($data);

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Industry settings saved.');
    }

    public function editor(Industry $industry)
    {
        $industry->load(['sections' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);

        $sectionsMeta = [
            'hero' => 'Hero Banner',
            'intro' => 'Overview / Intro',
            'features' => 'Core Capabilities Grid',
            'reasons' => 'Solutions & Value Pillars',
            'spotlight' => 'Security & Governance Spotlight',
            'faq' => 'Industry FAQs',
            'cta' => 'Closing Call to Action',
        ];
        $templates = config('section_templates', []);
        $orderedTokens = $industry->orderedSectionTokens();
        $sectionsById = $industry->sections->keyBy('id');

        return view('admin.web-pages.industries.editor', compact(
            'industry',
            'sectionsMeta',
            'templates',
            'orderedTokens',
            'sectionsById'
        ));
    }

    public function previewSection(Request $request, Industry $industry, string $type)
    {
        $template = config('section_templates.' . $type);
        abort_unless($template, 404);

        return response()->json(
            $this->buildSectionPreviewResponse(
                $request,
                $type,
                $template,
                'services.sections.service-section',
                ['industry' => $industry]
            )
        );
    }

    public function storeSection(Request $request, Industry $industry)
    {
        $templates = config('section_templates', []);
        $industry->load(['sections' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);
        $tokens = $industry->orderedSectionTokens();

        $validated = $request->validate([
            'section_type' => 'required|string|in:' . implode(',', array_keys($templates)),
            'sort_order' => 'required|integer|min:1|max:' . (count($tokens) + 1),
            'content' => 'nullable|array',
        ]);

        $template = $templates[$validated['section_type']];
        $content = $this->validatedNewSectionContent(
            $request,
            $validated['section_type'],
            $template,
            'industries/sections'
        );

        DB::transaction(function () use ($industry, $validated, $content, $tokens): void {
            $newSection = $industry->sections()->create([
                'section_type' => $validated['section_type'],
                'content' => $content,
                'sort_order' => count($tokens) + 1,
                'is_active' => true,
            ]);

            array_splice($tokens, $validated['sort_order'] - 1, 0, ['section:' . $newSection->id]);
            $tokens = array_values($tokens);
            $industry->update(['section_order' => $tokens]);

            $this->syncAddedSectionSortOrders($industry, $tokens);
        });

        $successMessage = $validated['section_type'] === 'custom'
            ? 'Custom section added.'
            : 'Section added at position ' . $validated['sort_order'] . '.';

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', $successMessage);
    }

    public function savePage(Request $request, Industry $industry)
    {
        $rules = [
            // 1. Hero
            'hero_eyebrow' => ['nullable', 'string', 'max:120'],
            'hero_title' => ['nullable', 'string', 'max:255'],
            'hero_description' => ['nullable', 'string'],
            'hero_cta_text' => ['nullable', 'string', 'max:80'],
            'hero_cta_link' => ['nullable', 'string', 'max:500'],
            'hero_secondary_text' => ['nullable', 'string', 'max:80'],
            'hero_secondary_link' => ['nullable', 'string', 'max:500'],
            'hero_index_label' => ['nullable', 'string', 'max:120'],

            // 2. Intro
            'intro_eyebrow' => ['nullable', 'string', 'max:120'],
            'intro_heading' => ['nullable', 'string', 'max:255'],
            'intro_description' => ['nullable', 'string'],
            'intro_link_text' => ['nullable', 'string', 'max:100'],
            'intro_link_url' => ['nullable', 'string', 'max:500'],
            'intro_note_title' => ['nullable', 'string', 'max:150'],
            'intro_note_text' => ['nullable', 'string', 'max:300'],

            // 3. Features
            'features_eyebrow' => ['nullable', 'string', 'max:120'],
            'features_heading' => ['nullable', 'string', 'max:255'],
            'features_description' => ['nullable', 'string'],
            'features' => ['nullable', 'array', 'max:12'],
            'features.*.icon' => ['nullable', 'string', 'max:100'],
            'features.*.title' => ['nullable', 'string', 'max:160'],
            'features.*.description' => ['nullable', 'string', 'max:1000'],

            // 4. Reasons
            'reasons_eyebrow' => ['nullable', 'string', 'max:120'],
            'reasons_heading' => ['nullable', 'string', 'max:255'],
            'reasons_description' => ['nullable', 'string'],
            'reasons' => ['nullable', 'array', 'max:12'],
            'reasons.*.title' => ['nullable', 'string', 'max:160'],
            'reasons.*.description' => ['nullable', 'string', 'max:1000'],

            // 5. Spotlight
            'spotlight_eyebrow' => ['nullable', 'string', 'max:120'],
            'spotlight_heading' => ['nullable', 'string', 'max:255'],
            'spotlight_description' => ['nullable', 'string'],

            // 6. FAQs
            'faq_eyebrow' => ['nullable', 'string', 'max:120'],
            'faq_heading' => ['nullable', 'string', 'max:255'],
            'faq_description' => ['nullable', 'string'],
            'faqs' => ['nullable', 'array', 'max:15'],
            'faqs.*.question' => ['nullable', 'string', 'max:300'],
            'faqs.*.answer' => ['nullable', 'string', 'max:3000'],

            // 7. CTA
            'cta_eyebrow' => ['nullable', 'string', 'max:120'],
            'cta_heading' => ['nullable', 'string', 'max:255'],
            'cta_description' => ['nullable', 'string'],
            'cta_primary_text' => ['nullable', 'string', 'max:80'],
            'cta_primary_link' => ['nullable', 'string', 'max:500'],
            'cta_whatsapp_text' => ['nullable', 'string', 'max:80'],
            'cta_whatsapp_link' => ['nullable', 'string', 'max:500'],
        ];

        foreach (self::SECTION_IMAGE_FIELDS as $field) {
            $rules[$field] = ['nullable', 'string', 'max:500'];
            $rules[$field . '_file'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];
        }

        $sections = $industry->sections()->orderBy('sort_order')->orderBy('id')->get();
        $rules = array_merge($rules, [
            'sections' => ['nullable', 'array'],
            'removed_sections' => ['nullable', 'array'],
            'removed_sections.*' => ['required', 'integer', 'distinct'],
            'ordered_sections' => ['nullable', 'array'],
            'ordered_sections.*' => ['required', 'string', 'distinct'],
        ], $this->reusableSectionValidationRules($sections));

        $validated = $request->validate($rules);

        $removedIds = array_map('intval', $validated['removed_sections'] ?? []);
        $ownedRemovedIds = $sections->whereIn('id', $removedIds)->pluck('id')->all();
        abort_unless(count($ownedRemovedIds) === count($removedIds), 404);
        $removedLookup = array_fill_keys($ownedRemovedIds, true);

        $submittedOrder = $validated['ordered_sections'] ?? [];
        unset($validated['sections'], $validated['removed_sections'], $validated['ordered_sections']);

        foreach (self::SECTION_IMAGE_FIELDS as $field) {
            if ($request->hasFile($field . '_file')) {
                $validated[$field] = $request->file($field . '_file')->store('industries', 'public');
            }
            unset($validated[$field . '_file']);
        }

        $validated['features'] = collect($validated['features'] ?? [])
            ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['description'] ?? null)))
            ->values()
            ->all();

        $validated['reasons'] = collect($validated['reasons'] ?? [])
            ->filter(fn ($item) => is_array($item) && (filled($item['title'] ?? null) || filled($item['description'] ?? null)))
            ->values()
            ->all();

        $validated['faqs'] = collect($validated['faqs'] ?? [])
            ->filter(fn ($item) => is_array($item) && filled($item['question'] ?? null) && filled($item['answer'] ?? null))
            ->values()
            ->all();

        DB::transaction(function () use ($request, $industry, $validated, $sections, $ownedRemovedIds, $removedLookup, $submittedOrder): void {
            $this->persistUpdatedReusableSections(
                $request,
                $sections,
                $removedLookup,
                'industries/sections',
                'industries/sections'
            );

            if ($ownedRemovedIds) {
                $industry->sections()->whereIn('id', $ownedRemovedIds)->delete();
            }

            $industry->unsetRelation('sections');
            $remainingLookup = array_flip(array_merge(
                array_map(fn (string $key) => 'builtin:' . $key, Industry::BUILTIN_SECTIONS),
                $industry->sections()->pluck('id')->map(fn (int $id) => 'section:' . $id)->all()
            ));

            if (! empty($submittedOrder)) {
                $nextOrder = [];
                $seen = [];
                foreach ($submittedOrder as $token) {
                    if (is_string($token) && isset($remainingLookup[$token]) && ! isset($seen[$token])) {
                        $nextOrder[] = $token;
                        $seen[$token] = true;
                    }
                }
                foreach (array_keys($remainingLookup) as $token) {
                    if (! isset($seen[$token])) {
                        $nextOrder[] = $token;
                    }
                }
                $validated['section_order'] = $nextOrder;
            } elseif ($ownedRemovedIds && is_array($industry->section_order)) {
                $validated['section_order'] = array_values(array_filter(
                    $industry->section_order,
                    fn ($token) => is_string($token) && isset($remainingLookup[$token])
                ));
            }

            $industry->update($validated);
            if (isset($validated['section_order'])) {
                $this->syncAddedSectionSortOrders($industry, $validated['section_order']);
            }
        });

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Your industry page was saved successfully. All changes are now live.')
            ->with('page_saved', true);
    }

    private function syncAddedSectionSortOrders(Industry $industry, array $orderedTokens): void
    {
        $sectionsById = $industry->sections()->get()->keyBy('id');
        foreach ($orderedTokens as $position => $token) {
            if (! str_starts_with($token, 'section:')) {
                continue;
            }
            $id = (int) substr($token, strlen('section:'));
            $section = $sectionsById->get($id);
            if ($section) {
                $section->update(['sort_order' => $position + 1]);
            }
        }
    }

    public function destroy(Industry $industry)
    {
        $name = $industry->name;
        $industry->delete();

        return redirect()
            ->route('admin.industries.index')
            ->with('success', "Industry \"{$name}\" deleted.");
    }

    private function validatedSettings(Request $request, ?Industry $industry = null): array
    {
        $slugInput = $request->input('slug') ?: $request->input('name', '');
        $request->merge(['slug' => Str::slug((string) $slugInput)]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => [
                'required',
                'string',
                'max:140',
                'regex:/^(?!\d+$)[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('industries', 'slug')->ignore($industry?->id),
            ],
            'icon' => ['nullable', 'string', 'max:100'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:1000'],
            'meta_keywords' => ['nullable', 'string', 'max:1000'],
            'canonical_url' => ['nullable', 'string', 'max:2048'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'og_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'schema_markup' => ['nullable', 'string'],
        ]);

        if ($request->hasFile('og_image_file')) {
            $validated['og_image'] = $request->file('og_image_file')->store('industries/seo', 'public');
        }
        unset($validated['og_image_file']);

        $validated['is_published'] = $request->boolean('is_published');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        return $validated;
    }
}
