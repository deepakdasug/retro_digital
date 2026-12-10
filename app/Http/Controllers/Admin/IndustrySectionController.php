<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\IndustrySection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class IndustrySectionController extends Controller
{
    public function store(Request $request, Industry $industry)
    {
        $templates = IndustrySection::availableTemplates();
        $validated = $request->validate([
            'section_type' => ['required', 'string', Rule::in(array_keys($templates))],
            'sort_order' => ['required', 'integer', 'min:1', 'max:' . ($industry->sections()->count() + 1)],
            'content' => ['nullable', 'array'],
        ] + $this->contentRules($templates[$request->input('section_type')] ?? []));

        $template = $templates[$validated['section_type']];
        $content = $this->sectionContent($request, $validated['content'] ?? [], $template['fields'] ?? []);

        DB::transaction(function () use ($industry, $validated, $content): void {
            $orderedSections = $industry->sections()->lockForUpdate()->get()->all();
            $newSection = $industry->sections()->create([
                'section_type' => $validated['section_type'],
                'content' => $content,
                'sort_order' => count($orderedSections) + 1,
                'is_active' => true,
            ]);

            array_splice($orderedSections, $validated['sort_order'] - 1, 0, [$newSection]);
            foreach ($orderedSections as $index => $section) {
                if ($section->sort_order !== $index + 1) {
                    $section->update(['sort_order' => $index + 1]);
                }
            }
        });

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Section added to the industry page.');
    }

    public function update(Request $request, Industry $industry, IndustrySection $section)
    {
        abort_unless($section->industry_id === $industry->id, 404);

        $template = IndustrySection::availableTemplates()[$section->section_type] ?? null;
        abort_unless($template, 404);

        $validated = $request->validate([
            'editing_section_id' => ['required', 'integer', Rule::in([$section->id])],
            'sort_order' => ['required', 'integer', 'min:1', 'max:' . $industry->sections()->count()],
            'is_active' => ['nullable', 'boolean'],
            'content' => ['nullable', 'array'],
        ] + $this->contentRules($template));

        foreach ($template['fields'] ?? [] as $key => $field) {
            if (($field['type'] ?? '') === 'image') {
                $request->validate(["existing_images.{$key}" => ['nullable', 'string', 'max:500']]);
            } elseif (($field['type'] ?? '') === 'repeater') {
                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    if (($childField['type'] ?? '') === 'image') {
                        $request->validate([
                            "existing_images.{$key}.*.{$childKey}" => ['nullable', 'string', 'max:500'],
                        ]);
                    }
                }
            }
        }

        $content = $this->sectionContent(
            $request,
            $validated['content'] ?? [],
            $template['fields'] ?? [],
            is_array($section->content) ? $section->content : []
        );

        DB::transaction(function () use ($industry, $section, $validated, $content, $request): void {
            $sections = $industry->sections()->lockForUpdate()->get()->all();
            $orderedSections = array_values(array_filter(
                $sections,
                fn (IndustrySection $item): bool => $item->id !== $section->id
            ));

            array_splice($orderedSections, $validated['sort_order'] - 1, 0, [$section]);

            foreach ($orderedSections as $index => $item) {
                $attributes = ['sort_order' => $index + 1];
                if ($item->id === $section->id) {
                    $attributes['content'] = $content;
                    $attributes['is_active'] = $request->boolean('is_active');
                }
                if ($item->sort_order !== $attributes['sort_order'] || $item->id === $section->id) {
                    $item->update($attributes);
                }
            }
        });

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Section saved.');
    }

    public function destroy(Industry $industry, IndustrySection $section)
    {
        abort_unless($section->industry_id === $industry->id, 404);

        $imagePaths = $this->sectionImagePaths($section);

        DB::transaction(function () use ($industry, $section): void {
            $sections = $industry->sections()->lockForUpdate()->get();
            $section->delete();

            $remainingSections = $sections->reject(fn (IndustrySection $item): bool => $item->id === $section->id);
            foreach ($remainingSections->values() as $index => $item) {
                if ($item->sort_order !== $index + 1) {
                    $item->update(['sort_order' => $index + 1]);
                }
            }
        });

        if ($imagePaths !== []) {
            Storage::disk('public')->delete($imagePaths);
        }

        return redirect()
            ->route('admin.industries.editor', $industry)
            ->with('success', 'Section removed from the industry page.');
    }

    public function preview(Request $request, Industry $industry, string $type)
    {
        $template = IndustrySection::availableTemplates()[$type] ?? null;
        abort_unless($template, 404);

        $fields = $template['fields'] ?? [];
        $defaults = $this->previewDefaults($fields);
        $response = [
            'name' => $template['name'],
            'fields' => $fields,
            'defaults' => $defaults,
        ];

        if ($request->isMethod('post')) {
            $request->validate(['content' => ['nullable', 'array']]);
            $content = $this->mergePreviewContent($fields, $defaults, $request->input('content', []));
            $section = new IndustrySection([
                'section_type' => $type,
                'content' => $content,
            ]);
            $response['html'] = view('services.sections.service-section', [
                'section' => $section,
                'sectionType' => $type,
                'data' => $content,
                'service' => null,
            ])->render();
        }

        return response()->json($response);
    }

    private function contentRules(array $template): array
    {
        $rules = [];

        foreach ($template['fields'] ?? [] as $key => $field) {
            $path = "content.{$key}";
            if (($field['type'] ?? '') === 'repeater') {
                $rules[$path] = $field['rules'] ?? 'nullable|array';

                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    $rules["{$path}.*.{$childKey}"] = $childField['rules'] ?? 'nullable|string';
                }
            } elseif (($field['type'] ?? '') === 'image') {
                $rules[$path] = $field['rules'] ?? 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';
            } else {
                $rules[$path] = $field['rules'] ?? 'nullable|string';
            }
        }

        return $rules;
    }

    private function sectionContent(Request $request, array $validatedContent, array $fields, array $existingContent = []): array
    {
        $content = [];

        foreach ($fields as $key => $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'image') {
                $file = $request->file("content.{$key}");
                $content[$key] = $file
                    ? $file->store('industries/sections', 'public')
                    : $request->input("existing_images.{$key}", $existingContent[$key] ?? '');
                continue;
            }

            if ($type !== 'repeater') {
                $value = $validatedContent[$key] ?? $field['default'] ?? '';
                $content[$key] = is_scalar($value) ? (string) $value : '';
                continue;
            }

            $rows = [];
            foreach ($validatedContent[$key] ?? [] as $index => $submittedRow) {
                if (! is_array($submittedRow)) {
                    continue;
                }

                $row = [];
                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    if (($childField['type'] ?? '') === 'image') {
                        $file = $request->file("content.{$key}.{$index}.{$childKey}");
                        $row[$childKey] = $file
                            ? $file->store('industries/sections', 'public')
                            : $request->input(
                                "existing_images.{$key}.{$index}.{$childKey}",
                                $existingContent[$key][$index][$childKey] ?? ''
                            );
                        continue;
                    }

                    $value = $submittedRow[$childKey] ?? '';
                    $row[$childKey] = is_scalar($value) ? (string) $value : '';
                }

                if (collect($row)->contains(fn ($value) => filled($value))) {
                    $rows[] = $row;
                }
            }

            $content[$key] = $rows;
        }

        return $content;
    }

    private function previewDefaults(array $fields): array
    {
        $defaults = [];

        foreach ($fields as $key => $field) {
            if (($field['type'] ?? '') === 'repeater') {
                $defaults[$key] = [];
            } elseif (($field['type'] ?? '') === 'select') {
                $defaults[$key] = $field['default'] ?? array_key_first($field['options'] ?? []);
            } else {
                $defaults[$key] = $field['default'] ?? '';
            }
        }

        return $defaults;
    }

    private function mergePreviewContent(array $fields, array $defaults, array $submitted): array
    {
        foreach ($fields as $key => $field) {
            if (! array_key_exists($key, $submitted)) {
                continue;
            }

            if (($field['type'] ?? '') === 'repeater' && is_array($submitted[$key])) {
                $defaults[$key] = [];
                foreach ($submitted[$key] as $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $row = [];
                    foreach ($field['fields'] ?? [] as $childKey => $childField) {
                        $value = $item[$childKey] ?? '';
                        $row[$childKey] = ($childField['type'] ?? '') !== 'image' && is_scalar($value)
                            ? (string) $value
                            : '';
                    }
                    $defaults[$key][] = $row;
                }
            } elseif (($field['type'] ?? '') !== 'image' && is_scalar($submitted[$key])) {
                $defaults[$key] = (string) $submitted[$key];
            }
        }

        return $defaults;
    }

    private function sectionImagePaths(IndustrySection $section): array
    {
        $fields = IndustrySection::availableTemplates()[$section->section_type]['fields'] ?? [];
        $content = is_array($section->content) ? $section->content : [];
        $paths = [];

        foreach ($fields as $key => $field) {
            if (($field['type'] ?? '') === 'image' && is_string($content[$key] ?? null) && $content[$key] !== '') {
                $paths[] = $content[$key];
            }

            if (($field['type'] ?? '') !== 'repeater' || ! is_array($content[$key] ?? null)) {
                continue;
            }

            foreach ($content[$key] as $row) {
                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    if (($childField['type'] ?? '') === 'image' && is_string($row[$childKey] ?? null) && $row[$childKey] !== '') {
                        $paths[] = $row[$childKey];
                    }
                }
            }
        }

        return $paths;
    }
}
