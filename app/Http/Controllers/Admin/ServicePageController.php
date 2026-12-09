<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesReusableSections;
use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\Service;
use App\Models\ServiceSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ServicePageController extends Controller
{
    use HandlesReusableSections;
    private const PAGE_SECTIONS = [
        'services' => 'Services',
        'insights' => 'Insights',
        'industries' => 'Industries',
        'others' => 'Others',
    ];

    private const SERVICE_PAGE_SECTIONS = [
        'services' => 'Services',
        'insights' => 'Insights',
        'others' => 'Others',
    ];

    public function index(Request $request)
    {
        $webpageSearch = trim($request->string('webpage_search')->toString());
        $pages = Service::withCount('sections')
            ->when($webpageSearch !== '', fn ($query) => $query->where(function ($query) use ($webpageSearch) {
                $query->where('title', 'like', "%{$webpageSearch}%")
                    ->orWhere('slug', 'like', "%{$webpageSearch}%")
                    ->orWhere('page_section', 'like', "%{$webpageSearch}%");
            }))
            ->orderBy('page_section')->orderBy('title')->orderBy('id')
            ->paginate(10)->appends(['webpage_search' => $webpageSearch]);
        $sectionLabels = self::PAGE_SECTIONS;

        return view('admin.web-pages.services.service-index', compact('pages', 'sectionLabels', 'webpageSearch'));
    }

    public function create()
    {
        $service = new Service(['page_section' => 'services']);
        $sectionOptions = self::PAGE_SECTIONS;
        if (! request()->user()?->can('industries.create')) {
            unset($sectionOptions['industries']);
        }
        $isCreate = true;

        return view('admin.web-pages.services.service-settings', compact('service', 'sectionOptions', 'isCreate'));
    }

    public function store(Request $request)
    {
        $pageSection = $request->input('page_section', 'services');
        abort_unless(in_array($pageSection, array_keys(self::PAGE_SECTIONS), true), 422);

        if ($pageSection === 'industries') {
            abort_unless($request->user()?->can('industries.create'), 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => [
                'required',
                'string',
                'max:120',
                'regex:/^(?!\d+$)[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique($pageSection === 'industries' ? 'industries' : 'services', 'slug'),
            ],
            'page_section' => ['required', 'string', Rule::in(array_keys(self::PAGE_SECTIONS))],
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords' => 'nullable|string|max:1000',
            'og_image' => 'nullable|string|max:500',
            'og_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'schema_markup' => 'nullable|string',
        ]);

        if ($pageSection === 'industries') {
            $ogImage = $validated['og_image'] ?? null;
            if ($request->hasFile('og_image_file')) {
                $ogImage = $request->file('og_image_file')->store('industries/seo', 'public');
            }

            $industry = Industry::create([
                'name' => $validated['title'],
                'slug' => $validated['slug'],
                'icon' => 'fa-solid fa-industry',
                'sort_order' => (Industry::max('sort_order') ?? 0) + 1,
                'is_published' => true,
                'meta_title' => $validated['meta_title'] ?? null,
                'meta_description' => $validated['meta_description'] ?? null,
                'meta_keywords' => $validated['meta_keywords'] ?? null,
                'og_image' => $ogImage,
                'schema_markup' => $validated['schema_markup'] ?? null,
            ]);

            return redirect()
                ->route('admin.industries.editor', $industry)
                ->with('success', 'Industry page created with the industries layout. Add its sections in the visual editor.');
        }

        if ($request->hasFile('og_image_file')) {
            $validated['og_image'] = $request->file('og_image_file')->store('services/seo', 'public');
        }
        unset($validated['og_image_file']);

        $service = Service::create($validated);

        return redirect()->route('admin.webpages.editor', $service)->with('success', 'Webpage created. Add its sections in the visual editor.');
    }

    public function edit(Service $service)
    {
        $sectionOptions = self::SERVICE_PAGE_SECTIONS;
        $isCreate = false;

        return view('admin.web-pages.services.service-settings', compact('service', 'sectionOptions', 'isCreate'));
    }

    public function updateSettings(Request $request, Service $service)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'required|string|max:120|regex:/^(?!\d+$)[a-z0-9]+(?:-[a-z0-9]+)*$/|unique:services,slug,' . $service->id,
            'page_section' => ['required', 'string', Rule::in(array_keys(self::SERVICE_PAGE_SECTIONS))],
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords' => 'nullable|string|max:1000',
            'og_image' => 'nullable|string|max:500',
            'og_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120',
            'schema_markup' => 'nullable|string',
        ]);

        if ($request->hasFile('og_image_file')) {
            $validated['og_image'] = $request->file('og_image_file')->store('services/seo', 'public');
        }
        unset($validated['og_image_file']);

        $service->update($validated);

        return redirect()->route('admin.webpages.editor', $service)->with('success', 'Webpage settings saved.');
    }

    public function editor(Service $service)
    {
        $service->load(['sections' => fn ($query) => $query
            ->forPageLayout($service->page_section)->orderBy('sort_order')->orderBy('id')]);
        $templates = $this->layoutTemplates($service);
        $sectionLabels = self::PAGE_SECTIONS;

        $layout = config('page_layouts.' . $service->page_section . '.editor', 'admin.web-pages.services.service-editor');

        return view($layout, compact('service', 'templates', 'sectionLabels'));
    }

    public function storeSection(Request $request, Service $service)
    {
        $templates = $this->layoutTemplates($service);
        $validated = $request->validate([
            'section_type' => 'required|string|in:' . implode(',', array_keys($templates)),
            'sort_order' => 'required|integer|min:1|max:' . ($service->sections()->forPageLayout($service->page_section)->count() + 1),
            'content' => 'nullable|array',
        ]);

        if ($validated['section_type'] === 'custom') {
            $content = $this->customSectionContent($request, 'content');

            DB::transaction(function () use ($service, $validated, $content): void {
                $orderedSections = $service->sections()->forPageLayout($service->page_section)->orderBy('sort_order')->orderBy('id')->get()->all();
                $newSection = $service->sections()->create([
                    'section_type' => 'custom',
                    'content' => $content,
                    'sort_order' => count($orderedSections) + 1,
                    'is_active' => true,
                ]);

                array_splice($orderedSections, $validated['sort_order'] - 1, 0, [$newSection]);
                foreach ($orderedSections as $index => $section) {
                    $section->update(['sort_order' => $index + 1]);
                }
            });

            return redirect()->route('admin.webpages.editor', $service)->with('success', 'Custom section added.');
        }

        $template = $templates[$validated['section_type']];
        $content = $this->validatedNewSectionContent($request, $validated['section_type'], $template, 'services/sections');

        // If an FAQ section already exists, append new FAQ questions to it instead of creating a duplicate section
        if (in_array($validated['section_type'], ['faq', 'seo_faq'], true)) {
            $existingFaqSection = $service->sections()
                ->whereIn('section_type', ['faq', 'seo_faq'])
                ->first();

            if ($existingFaqSection) {
                $existingContent = is_array($existingFaqSection->content) ? $existingFaqSection->content : [];
                $existingItems = is_array($existingContent['items'] ?? null) ? $existingContent['items'] : [];

                $rawNewItems = is_array($content['items'] ?? null) ? $content['items'] : [];
                $validNewItems = [];

                foreach ($rawNewItems as $rawItem) {
                    if (!is_array($rawItem)) continue;

                    $question = trim((string) ($rawItem['question'] ?? $rawItem['title'] ?? ''));
                    $answer = trim((string) ($rawItem['answer'] ?? $rawItem['description'] ?? ''));

                    if ($question === '' && $answer === '') continue;

                    if ($existingFaqSection->section_type === 'seo_faq') {
                        $validNewItems[] = [
                            'title' => $question,
                            'description' => $answer,
                        ];
                    } else {
                        $validNewItems[] = [
                            'question' => $question,
                            'answer' => $answer,
                        ];
                    }
                }

                if (!empty($validNewItems)) {
                    $existingContent['items'] = array_merge($existingItems, $validNewItems);
                }

                if (!empty($content['heading']) && empty($existingContent['heading'])) {
                    $existingContent['heading'] = $content['heading'];
                }
                if (!empty($content['eyebrow']) && empty($existingContent['eyebrow'])) {
                    $existingContent['eyebrow'] = $content['eyebrow'];
                }
                if (!empty($content['subheading']) && empty($existingContent['subheading'])) {
                    $existingContent['subheading'] = $content['subheading'];
                }

                $existingFaqSection->update([
                    'content' => $existingContent,
                    'is_active' => true,
                ]);
                $service->touch();

                return redirect()->route('admin.webpages.editor', $service)
                    ->with('success', 'New FAQ question(s) successfully added to the existing FAQ section.');
            }
        }

        DB::transaction(function () use ($service, $validated, $content): void {
            $orderedSections = $service->sections()->forPageLayout($service->page_section)->orderBy('sort_order')->orderBy('id')->get()->all();
            $newSection = $service->sections()->create([
                'section_type' => $validated['section_type'],
                'content' => $content,
                'sort_order' => count($orderedSections) + 1,
                'is_active' => true,
            ]);

            array_splice($orderedSections, $validated['sort_order'] - 1, 0, [$newSection]);
            foreach ($orderedSections as $index => $section) {
                $section->update(['sort_order' => $index + 1]);
            }
        });

        return redirect()->route('admin.webpages.editor', $service)->with('success', 'Section added at position ' . $validated['sort_order'] . '.');
    }

    public function previewSection(Request $request, Service $service, string $type)
    {
        $template = $this->layoutTemplates($service)[$type] ?? null;
        abort_unless($template, 404);

        $previewView = $service->page_section === 'services'
            ? 'services.sections.service-section'
            : $template['view'];

        return response()->json(
            $this->buildSectionPreviewResponse($request, $type, $template, $previewView, ['service' => $service])
        );
    }

    private function layoutTemplates(Service $service): array
    {
        return array_diff_key(config('section_templates'), array_flip(ServiceSection::excludedLayoutTypes($service->page_section)));
    }

    public function savePage(Request $request, Service $service)
    {
        $sections = $service->sections()->forPageLayout($service->page_section)->get();
        $rules = array_merge([
            'sections' => 'nullable|array',
            'removed_sections' => 'nullable|array',
            'removed_sections.*' => 'required|integer|distinct',
            'ordered_sections' => 'nullable|array',
            'ordered_sections.*' => 'required|integer|distinct',
            'schema_markup' => 'nullable|string',
        ], $this->reusableSectionValidationRules($sections));

        $validated = $request->validate($rules);

        $removedIds = $validated['removed_sections'] ?? [];
        $ownedIds = $sections->whereIn('id', $removedIds)->pluck('id')->all();
        abort_unless(count($ownedIds) === count($removedIds), 404);
        $removedLookup = array_fill_keys(array_map('intval', $ownedIds), true);
        $orderedIds = array_map('intval', $validated['ordered_sections'] ?? []);
        $ownedOrderedIds = $sections->whereIn('id', $orderedIds)->pluck('id')->all();
        abort_unless(count($ownedOrderedIds) === count($orderedIds), 404);

        DB::transaction(function () use ($request, $service, $sections, $ownedIds, $removedLookup, $orderedIds): void {
            $this->persistUpdatedReusableSections($request, $sections, $removedLookup, 'services/seo', 'services/sections');

            if ($ownedIds) {
                $service->sections()->whereIn('id', $ownedIds)->delete();
            }

            $remainingSections = $service->sections()->forPageLayout($service->page_section)->get()->all();
            $orderLookup = array_flip($orderedIds);
            usort($remainingSections, function (ServiceSection $left, ServiceSection $right) use ($orderLookup): int {
                $leftPosition = $orderLookup[$left->id] ?? PHP_INT_MAX;
                $rightPosition = $orderLookup[$right->id] ?? PHP_INT_MAX;

                return ($leftPosition <=> $rightPosition)
                    ?: ($left->sort_order <=> $right->sort_order)
                    ?: ($left->id <=> $right->id);
            });
            foreach ($remainingSections as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
            if ($request->has('schema_markup')) {
                $service->schema_markup = $request->input('schema_markup');
                $service->save();
            } else {
                $service->touch();
            }
        });

        return redirect()->route('admin.webpages.editor', $service)
            ->with('success', 'Your page was saved successfully. All changes are now live.')
            ->with('page_saved', true);
    }

    public function updateSection(Request $request, Service $service, ServiceSection $section)
    {
        abort_unless((int) $section->service_id === (int) $service->id, 404);
        $template = config('section_templates.' . $section->section_type);
        abort_unless($template, 404);

        if ($section->section_type === 'custom') {
            $section->update([
                'content' => $this->customSectionContent($request, 'content'),
                'is_active' => $request->boolean('is_active'),
            ]);

            return redirect()->route('admin.webpages.editor', $service)->with('success', 'Custom section saved.');
        }

        $rules = ['is_active' => 'nullable|boolean'];
        foreach ($template['fields'] as $key => $field) {
            if (($field['type'] ?? '') === 'repeater') {
                $rules["content.$key"] = 'nullable|array|max:12';
                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    $rules["content.$key.*.$childKey"] = $childField['rules'] ?? 'nullable|string|max:1000';
                    if (($childField['type'] ?? '') === 'image') {
                        $rules["existing_images.$key.*.$childKey"] = 'nullable|string|max:1000';
                    }
                }
            } elseif (($field['type'] ?? '') === 'image') {
                $rules["content.$key"] = 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';
            } else {
                $rules["content.$key"] = $field['rules'] ?? 'nullable|string|max:10000';
            }
        }
        $request->validate($rules);

        $content = $request->input('content', []);
        foreach ($template['fields'] as $key => $field) {
            if (($field['type'] ?? '') === 'repeater') {
                $content[$key] = $this->storeRepeaterImages(
                    $request,
                    "content.$key",
                    "existing_images.$key",
                    $request->input("content.$key", []),
                    $field['fields'] ?? [],
                    data_get($section->content, $key, [])
                );
                continue;
            }
            if (($field['type'] ?? '') !== 'image') {
                continue;
            }

            if ($request->hasFile("content.$key")) {
                $content[$key] = $request->file("content.$key")->store('services/seo', 'public');
            } else {
                $content[$key] = $request->input("existing_images.$key", $section->content[$key] ?? '');
            }
        }

        $section->update([
            'content' => $content,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.webpages.editor', $service)->with('success', 'Section saved.');
    }

    public function destroySection(Service $service, ServiceSection $section)
    {
        abort_unless((int) $section->service_id === (int) $service->id, 404);
        $section->delete();
        $service->sections()->orderBy('sort_order')->orderBy('id')->get()
            ->each(fn (ServiceSection $item, int $index) => $item->update(['sort_order' => $index + 1]));

        return redirect()->route('admin.webpages.editor', $service)->with('success', 'Section removed.');
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return redirect()->route('admin.dashboard', ['tab' => 'webpage'])->with('success', 'Webpage deleted.');
    }

    public function uploadMedia(Request $request)
    {
        $request->validate([
            'image' => ['nullable', 'file', 'max:20480', 'mimes:jpeg,png,jpg,gif,webp,svg'],
            'upload' => ['nullable', 'file', 'max:20480', 'mimes:jpeg,png,jpg,gif,webp,svg'],
        ]);

        $file = $request->file('image') ?? $request->file('upload');
        if (!$file || !$file->isValid()) {
            return response()->json(['error' => 'Please select a valid image file (PNG, JPG, WEBP, GIF, SVG up to 20MB).'], 422);
        }

        $path = $file->store('services/sections', 'public');
        $url = asset('storage/' . $path);

        return response()->json([
            'success' => true,
            'url' => $url,
            'path' => $path,
            'filename' => $file->getClientOriginalName(),
        ]);
    }
}
