<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\ServiceSection;
use Illuminate\Http\Request;

trait HandlesReusableSections
{
    /**
     * Build a JSON preview payload (GET fields/defaults or POST rendered HTML) for a section template.
     */
    protected function buildSectionPreviewResponse(
        Request $request,
        string $type,
        array $template,
        string $previewView,
        array $viewContext = []
    ): array {
        if ($type === 'custom') {
            $response = [
                'name' => $template['name'],
                'customBuilder' => true,
            ];

            if ($request->isMethod('get')) {
                $response['defaults'] = [
                    'html' => $this->defaultCustomSectionHtml(),
                    'css' => $this->defaultCustomSectionCss(),
                    'js' => $this->defaultCustomSectionJs(),
                    'schema' => [],
                    'values' => [],
                ];
            }

            if ($request->isMethod('post')) {
                $content = $this->customSectionContent($request, 'content', false);
                $section = new ServiceSection(['content' => $content]);
                $response['html'] = view('services.sections.service-section', array_merge($viewContext, [
                    'data' => $content,
                    'section' => $section,
                    'sectionType' => 'custom',
                ]))->render();
            }

            return $response;
        }

        $defaults = $this->sectionPreviewDefaults($template['fields']);
        $data = $request->isMethod('post')
            ? $this->mergeSectionPreviewData($template['fields'], $defaults, $request->input('content', []))
            : $defaults;

        $response = [
            'name' => $template['name'],
            'fields' => $template['fields'],
            'defaults' => $defaults,
        ];

        if ($request->isMethod('post')) {
            $response['html'] = view($previewView, array_merge($viewContext, [
                'data' => $data,
                'section' => null,
                'sectionType' => $type,
            ]))->render();
        }

        return $response;
    }

    /**
     * Validate and build content array when storing a new reusable section.
     */
    protected function validatedNewSectionContent(
        Request $request,
        string $sectionType,
        array $template,
        string $storageDir = 'services/sections'
    ): array {
        if ($sectionType === 'custom') {
            return $this->customSectionContent($request, 'content', true, $storageDir);
        }

        $fieldRules = [];
        foreach ($template['fields'] as $key => $field) {
            $type = $field['type'] ?? 'text';
            if ($type === 'repeater') {
                $fieldRules["content.{$key}"] = $field['rules'] ?? 'nullable|array';
                foreach ($field['fields'] ?? [] as $childKey => $childField) {
                    $fieldRules["content.{$key}.*.{$childKey}"] = $childField['rules'] ?? 'nullable|string';
                }
            } elseif ($type === 'image') {
                $fieldRules["content.{$key}"] = 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';
            } else {
                $fieldRules["content.{$key}"] = $field['rules'] ?? 'nullable|string';
            }
        }
        $request->validate($fieldRules);

        $defaults = $this->sectionPreviewDefaults($template['fields']);
        $content = [];
        foreach ($template['fields'] as $key => $field) {
            if (($field['type'] ?? '') === 'image') {
                $content[$key] = $request->file("content.{$key}")
                    ? $request->file("content.{$key}")->store($storageDir, 'public')
                    : '';
            } elseif (($field['type'] ?? '') === 'repeater') {
                $content[$key] = $this->storeRepeaterImages(
                    $request,
                    "content.{$key}",
                    "existing_images.{$key}",
                    $request->input("content.{$key}", []),
                    $field['fields'] ?? [],
                    [],
                    $storageDir
                );
            } else {
                $content[$key] = $request->input("content.{$key}", $defaults[$key] ?? '');
            }
        }

        return $content;
    }

    /**
     * Append validation rules for editable reusable sections inside a bulk save request.
     */
    protected function reusableSectionValidationRules(iterable $sections): array
    {
        $rules = [];

        foreach ($sections as $section) {
            $template = config('section_templates.' . $section->section_type);
            if (! $template || $section->section_type === 'custom') {
                continue;
            }

            $prefix = 'sections.' . $section->id;
            $rules[$prefix] = 'nullable|array';
            $rules[$prefix . '.is_active'] = 'nullable|boolean';
            foreach ($template['fields'] as $key => $field) {
                $fieldPath = $prefix . '.content.' . $key;
                if (($field['type'] ?? '') === 'repeater') {
                    $rules[$fieldPath] = 'nullable|array|max:12';
                    foreach ($field['fields'] ?? [] as $childKey => $childField) {
                        $rules[$fieldPath . '.*.' . $childKey] = $childField['rules'] ?? 'nullable|string|max:1000';
                        if (($childField['type'] ?? '') === 'image') {
                            $rules[$prefix . '.existing_images.' . $key . '.*.' . $childKey] = 'nullable|string|max:1000';
                        }
                    }
                } elseif (($field['type'] ?? '') === 'image') {
                    $rules[$fieldPath] = 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:5120';
                    $rules[$prefix . '.existing_images.' . $key] = 'nullable|string|max:1000';
                } else {
                    $rules[$fieldPath] = $field['rules'] ?? 'nullable|string|max:10000';
                }
            }
        }

        return $rules;
    }

    /**
     * Persist edits for reusable sections during a bulk page save.
     */
    protected function persistUpdatedReusableSections(
        Request $request,
        iterable $sections,
        array $removedLookup,
        string $imageStorageDir = 'services/seo',
        string $repeaterStorageDir = 'services/sections'
    ): void {
        foreach ($sections as $section) {
            if (isset($removedLookup[(int) $section->id]) || ! $request->has("sections.{$section->id}")) {
                continue;
            }

            $template = config('section_templates.' . $section->section_type);
            if (! $template) {
                continue;
            }

            if ($section->section_type === 'custom') {
                $section->update([
                    'content' => $this->customSectionContent(
                        $request,
                        "sections.{$section->id}.content",
                        true,
                        $repeaterStorageDir
                    ),
                    'is_active' => $request->boolean("sections.{$section->id}.is_active"),
                ]);
                continue;
            }

            $content = [];
            foreach ($template['fields'] as $key => $field) {
                if (($field['type'] ?? '') === 'repeater') {
                    $items = $request->input("sections.{$section->id}.content.{$key}", []);
                    $content[$key] = $this->storeRepeaterImages(
                        $request,
                        "sections.{$section->id}.content.{$key}",
                        "sections.{$section->id}.existing_images.{$key}",
                        $items,
                        $field['fields'] ?? [],
                        data_get($section->content, $key, []),
                        $repeaterStorageDir
                    );
                } elseif (($field['type'] ?? '') === 'image') {
                    $file = $request->file("sections.{$section->id}.content.{$key}");
                    $content[$key] = $file
                        ? $file->store($imageStorageDir, 'public')
                        : $request->input("sections.{$section->id}.existing_images.{$key}", data_get($section->content, $key, ''));
                } else {
                    $content[$key] = $request->input("sections.{$section->id}.content.{$key}", '');
                }
            }

            $section->update([
                'content' => $content,
                'is_active' => $request->boolean("sections.{$section->id}.is_active"),
            ]);
        }
    }

    protected function customSectionContent(
        Request $request,
        string $prefix,
        bool $storeUploads = true,
        string $storageDir = 'services/sections'
    ): array {
        $path = fn (string $field): string => $prefix === '' ? $field : $prefix . '.' . $field;
        $rules = [
            $path('schema') => ['nullable', 'array', 'max:30'],
            $path('schema.*.key') => ['required', 'string', 'max:40', 'distinct', 'regex:/^[A-Za-z][A-Za-z0-9_]{0,39}$/'],
            $path('schema.*.label') => ['required', 'string', 'max:100'],
            $path('schema.*.type') => ['required', 'in:heading,paragraph,text,image,video,link'],
            $path('values') => ['nullable', 'array'],
            $path('html') => ['nullable', 'string', 'max:500000'],
            $path('css') => ['nullable', 'string', 'max:500000'],
            $path('js') => ['nullable', 'string', 'max:500000'],
        ];

        foreach ($request->input($path('schema'), []) as $field) {
            if (
                ! is_array($field)
                || empty($field['key'])
                || ! preg_match('/^[A-Za-z][A-Za-z0-9_]{0,39}$/', (string) $field['key'])
            ) {
                continue;
            }

            $key = (string) $field['key'];
            if (in_array($field['type'] ?? '', ['image', 'video'], true)) {
                $existingPath = $path('existing_values.' . $key);
                $valuePath = $path('values.' . $key);
                if ($request->hasFile($valuePath)) {
                    $rules[$valuePath] = ($field['type'] === 'image')
                        ? ['file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:15360']
                        : ['file', 'mimetypes:video/mp4,video/webm,video/ogg', 'max:51200'];
                } else {
                    $rules[$valuePath] = ['nullable', 'string', 'max:1000'];
                }
                $rules[$existingPath] = ['nullable', 'string', 'max:1000'];
            } elseif (($field['type'] ?? '') === 'link') {
                $rules[$path('values.' . $key)] = ['nullable', 'string', 'max:2000'];
            } else {
                $rules[$path('values.' . $key)] = ['nullable', 'string', 'max:50000'];
            }
        }

        $request->validate($rules);
        $schema = array_values($request->input($path('schema'), []));
        $values = [];

        foreach ($schema as $field) {
            $key = $field['key'];
            if (in_array($field['type'], ['image', 'video'], true)) {
                $file = $request->file($path('values.' . $key));
                $existing = $request->input($path('existing_values.' . $key), '');
                $textValue = $request->input($path('values.' . $key), '');
                if ($file && $storeUploads) {
                    $values[$key] = $file->store($storageDir, 'public');
                } elseif ($file && ! $storeUploads && $field['type'] === 'image') {
                    $values[$key] = 'data:' . $file->getMimeType() . ';base64,' . base64_encode(file_get_contents($file->getRealPath()));
                } elseif (! empty($existing)) {
                    $values[$key] = (string) $existing;
                } else {
                    $values[$key] = is_string($textValue) ? $textValue : '';
                }
            } else {
                $values[$key] = (string) $request->input($path('values.' . $key), '');
            }
        }

        return [
            'schema' => $schema,
            'values' => $values,
            'html' => (string) $request->input($path('html'), ''),
            'css' => (string) $request->input($path('css'), ''),
            'js' => (string) $request->input($path('js'), ''),
        ];
    }

    protected function mergeSectionPreviewData(array $fields, array $defaults, array $submitted): array
    {
        foreach ($fields as $key => $field) {
            if (! array_key_exists($key, $submitted)) continue;
            if (($field['type'] ?? '') === 'repeater' && is_array($submitted[$key])) {
                foreach ($submitted[$key] as $index => $item) {
                    if (is_array($item)) {
                        $defaults[$key][$index] ??= $this->sectionPreviewDefaults($field['fields'] ?? []);
                        $defaults[$key][$index] = $this->mergeSectionPreviewData($field['fields'] ?? [], $defaults[$key][$index], $item);
                    }
                }
            } elseif (($field['type'] ?? '') !== 'image' && is_scalar($submitted[$key])) {
                $defaults[$key] = (string) $submitted[$key];
            }
        }

        return $defaults;
    }

    protected function sectionPreviewDefaults(array $fields): array
    {
        $defaults = [];

        foreach ($fields as $key => $field) {
            $type = $field['type'] ?? 'text';

            if ($type === 'repeater') {
                $defaults[$key] = [];
                for ($index = 0; $index < 3; $index++) {
                    $defaults[$key][] = $this->sectionPreviewDefaults($field['fields'] ?? []);
                }
                continue;
            }

            if ($type === 'image') {
                $defaults[$key] = '';
                continue;
            }

            if (array_key_exists('default', $field)) {
                $defaults[$key] = $field['default'];
                continue;
            }

            if ($type === 'select') {
                $defaults[$key] = array_key_first($field['options'] ?? []) ?? '';
                continue;
            }

            $defaults[$key] = $this->sectionSampleValue((string) $key, $field);
        }

        return $defaults;
    }

    protected function sectionSampleValue(string $key, array $field): string
    {
        $key = strtolower($key);
        $label = strtolower($field['label'] ?? $key);

        if (str_contains($key, 'eyebrow')) return 'A better way forward';
        if (str_contains($key, 'heading') || ($key === 'title' && ! str_contains($label, 'item'))) {
            return 'A clear solution for your business';
        }
        if ($key === 'title') return 'A valuable benefit';
        if (str_contains($key, 'question')) return 'What should I expect?';
        if (str_contains($key, 'answer')) return 'We will guide you through every step with a clear plan tailored to your needs.';
        if (str_contains($key, 'icon')) return 'fa-solid fa-star';
        if (str_contains($key, 'button') && str_contains($key, 'text') || str_contains($key, 'cta_text')) return 'Get started';
        if (str_contains($key, 'link')) return '#contact';
        if ($key === 'value' || str_contains($key, 'metric')) return '01';
        if ($key === 'label') return 'A result that matters';
        if (in_array($key, ['body', 'description', 'subtitle', 'subheading', 'intro', 'supporting_copy'], true)) {
            return 'Use this space to explain your offer, share its value, and help visitors understand what to do next.';
        }

        if (str_contains($label, 'description') || str_contains($label, 'support')) {
            return 'Add a short explanation of this benefit and how it helps your customers.';
        }

        return 'Add ' . ($field['label'] ?? str_replace('_', ' ', $key));
    }

    protected function storeRepeaterImages(
        Request $request,
        string $inputPrefix,
        string $existingPrefix,
        array $items,
        array $childFields,
        array $fallbackItems = [],
        string $storageDir = 'services/sections'
    ): array {
        foreach ($items as $index => &$item) {
            if (! is_array($item)) continue;

            foreach ($childFields as $childKey => $childField) {
                if (($childField['type'] ?? '') !== 'image') continue;

                $file = $request->file("{$inputPrefix}.{$index}.{$childKey}");
                $existing = $request->input(
                    "{$existingPrefix}.{$index}.{$childKey}",
                    data_get($fallbackItems, "{$index}.{$childKey}", $item[$childKey] ?? '')
                );
                $item[$childKey] = $file ? $file->store($storageDir, 'public') : $existing;
            }
        }
        unset($item);

        return $items;
    }

    protected function defaultCustomSectionHtml(): string
    {
        return <<<'HTML'
<section class="custom-hero-banner">
  <div class="custom-hero-container">
    <div class="custom-hero-content">
      <span class="custom-badge">CUSTOM DESIGN ENGINE</span>
      <h2 class="custom-title">Build Anything With Raw HTML & CSS</h2>
      <p class="custom-description">Create bespoke sections with full design freedom. Upload images, write custom styles, and build high-converting layouts.</p>
      <div class="custom-actions">
        <a href="/contact#contact" class="custom-btn">Get Started Today <i class="fa-solid fa-arrow-right"></i></a>
      </div>
    </div>
    <div class="custom-hero-media">
      <div class="custom-image-card">
        <img src="/assets/images/retrotech-mark.png" alt="Section Banner" class="custom-banner-img">
        <div class="custom-floating-tag">
          <i class="fa-solid fa-bolt"></i> 100% Fully Customizable
        </div>
      </div>
    </div>
  </div>
</section>
HTML;
    }

    protected function defaultCustomSectionCss(): string
    {
        return <<<'CSS'
.custom-hero-banner {
  padding: clamp(3rem, 6vw, 5rem) 1.5rem;
  background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 50%, #f4fbf7 100%);
  border-radius: 24px;
  margin: 1.5rem auto;
  max-width: 1240px;
  box-shadow: 0 10px 30px -10px rgba(22, 101, 52, 0.08);
  font-family: 'Inter', sans-serif;
  color: #1e293b;
}

.custom-hero-container {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  align-items: center;
  gap: 3rem;
}

.custom-badge {
  display: inline-block;
  padding: 6px 14px;
  border-radius: 100px;
  background: #dcfce7;
  color: #15803d;
  font-size: 0.82rem;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  margin-bottom: 1.25rem;
}

.custom-title {
  font-size: clamp(2rem, 3.8vw, 3.2rem);
  font-weight: 800;
  line-height: 1.2;
  color: #0f172a;
  margin-bottom: 1.25rem;
  letter-spacing: -0.02em;
}

.custom-description {
  font-size: 1.1rem;
  line-height: 1.7;
  color: #475569;
  margin-bottom: 2rem;
}

.custom-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 14px 28px;
  background: #166534;
  color: #ffffff;
  border-radius: 12px;
  font-weight: 600;
  font-size: 1rem;
  text-decoration: none;
  transition: all 0.25s ease;
  box-shadow: 0 4px 14px rgba(22, 101, 52, 0.25);
}

.custom-btn:hover {
  background: #14532d;
  transform: translateY(-2px);
  box-shadow: 0 6px 20px rgba(22, 101, 52, 0.35);
}

.custom-hero-media {
  display: flex;
  justify-content: center;
  position: relative;
}

.custom-image-card {
  position: relative;
  border-radius: 20px;
  overflow: hidden;
  box-shadow: 0 20px 40px -15px rgba(0, 0, 0, 0.12);
  background: #ffffff;
  border: 1px solid #e2e8f0;
}

.custom-banner-img {
  width: 100%;
  height: auto;
  display: block;
  object-fit: cover;
}

.custom-floating-tag {
  position: absolute;
  bottom: 16px;
  left: 16px;
  background: rgba(15, 23, 42, 0.85);
  backdrop-filter: blur(8px);
  color: #ffffff;
  padding: 8px 14px;
  border-radius: 30px;
  font-size: 0.85rem;
  font-weight: 600;
  display: flex;
  align-items: center;
  gap: 8px;
}

.custom-floating-tag i {
  color: #4ade80;
}

@media (max-width: 900px) {
  .custom-hero-container {
    grid-template-columns: 1fr;
    gap: 2.5rem;
    text-align: center;
  }
  .custom-hero-media {
    order: -1;
  }
  .custom-btn {
    margin: 0 auto;
  }
}
CSS;
    }

    protected function defaultCustomSectionJs(): string
    {
        return <<<'JS'
// Custom JavaScript:
// Access all dynamic schema fields via window.sectionData
console.log('Custom section loaded with data:', window.sectionData);
JS;
    }
}
