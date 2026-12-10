<div class="service-field service-field-full service-visibility-field">
    <label class="service-visibility-toggle"><input type="checkbox" name="sections[{{ $section->id }}][is_active]" value="1" @checked(old('sections.' . $section->id . '.is_active', $section->is_active))><span>Show this section to visitors</span></label>
    <small class="service-visibility-hint">When enabled, this section appears on the live page after you save.</small>
</div>
<div class="service-field">
    <label for="section-order-{{ $section->id }}">Display order</label>
    <input id="section-order-{{ $section->id }}" type="number" value="{{ old('sections.' . $section->id . '.sort_order', $position) }}" min="1" max="{{ $totalSections }}" data-section-order data-section-id="{{ $section->id }}">
    <small>Position 1–{{ $totalSections }}. Other sections shift to make room.</small>
</div>
@if($section->section_type === 'custom')
    @include('admin.web-pages.services.service-custom-section-fields', ['section' => $section, 'data' => $data])
@else
    @foreach($template['fields'] as $key => $field)
        @php($value = old('sections.' . $section->id . '.content.' . $key, data_get($data, $key, $field['default'] ?? '')))
        @if(($field['type'] ?? '') === 'repeater')
            @php($items = old('sections.' . $section->id . '.content.' . $key, data_get($data, $key, [])))
            <div class="service-field service-field-full" data-repeater="{{ $section->id }}-{{ $key }}">
                <label>{{ $field['label'] }}</label>
                <div class="service-repeater-items">
                    @foreach($items as $rowIndex => $item)
                        <div class="service-repeater-item">
                            @foreach($field['fields'] ?? [] as $childKey => $childField)
                                <div class="service-field">
                                    <label>{{ $childField['label'] ?? \Illuminate\Support\Str::headline($childKey) }}</label>
                                    @if(($childField['type'] ?? 'text') === 'image')
                                        @php($childImage = data_get($item, $childKey, ''))
                                        @if($childImage)
                                            @php($childImageSrc = str_starts_with($childImage, 'http') ? $childImage : (str_starts_with($childImage, 'assets/') || str_starts_with($childImage, 'storage/') ? asset($childImage) : asset('storage/' . $childImage)))
                                            <img class="service-existing-image" src="{{ $childImageSrc }}" alt="Current {{ strtolower($childField['label'] ?? 'item') }}">
                                        @endif
                                        <input type="hidden" name="sections[{{ $section->id }}][existing_images][{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" value="{{ $childImage }}">
                                        <input type="file" name="sections[{{ $section->id }}][content][{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                    @elseif(($childField['type'] ?? 'text') === 'textarea')
                                        <textarea name="sections[{{ $section->id }}][content][{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]">{{ data_get($item, $childKey) }}</textarea>
                                    @else
                                        <input name="sections[{{ $section->id }}][content][{{ $key }}][{{ $rowIndex }}][{{ $childKey }}]" value="{{ data_get($item, $childKey) }}">
                                    @endif
                                </div>
                            @endforeach
                            <button type="button" data-remove-item aria-label="Remove item"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    @endforeach
                </div>
                <button class="service-editor-save" type="button" data-add-item>Add item</button>
                <template data-repeater-template>
                    <div class="service-repeater-item">
                        @foreach($field['fields'] ?? [] as $childKey => $childField)
                            <div class="service-field">
                                <label>{{ $childField['label'] ?? \Illuminate\Support\Str::headline($childKey) }}</label>
                                @if(($childField['type'] ?? 'text') === 'image')
                                    <input type="hidden" name="sections[{{ $section->id }}][existing_images][{{ $key }}][__INDEX__][{{ $childKey }}]" value="">
                                    <input type="file" name="sections[{{ $section->id }}][content][{{ $key }}][__INDEX__][{{ $childKey }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                                @elseif(($childField['type'] ?? 'text') === 'textarea')
                                    <textarea name="sections[{{ $section->id }}][content][{{ $key }}][__INDEX__][{{ $childKey }}]"></textarea>
                                @else
                                    <input name="sections[{{ $section->id }}][content][{{ $key }}][__INDEX__][{{ $childKey }}]">
                                @endif
                            </div>
                        @endforeach
                        <button type="button" data-remove-item aria-label="Remove item"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                </template>
            </div>
        @else
            <div class="service-field {{ in_array($field['type'] ?? '', ['textarea', 'richtext', 'image']) ? 'service-field-full' : '' }}">
                <label for="field-{{ $section->id }}-{{ $key }}">{{ $field['label'] }}</label>
                @if(($field['type'] ?? '') === 'image')
                    @if($value)
                        @php($imageSrc = str_starts_with($value, 'http') ? $value : (str_starts_with($value, 'assets/') || str_starts_with($value, 'storage/') ? asset($value) : asset('storage/' . $value)))
                        <img class="service-existing-image" src="{{ $imageSrc }}" alt="Current section image">
                    @endif
                    <input type="hidden" name="sections[{{ $section->id }}][existing_images][{{ $key }}]" value="{{ $value }}">
                    <input id="field-{{ $section->id }}-{{ $key }}" type="file" name="sections[{{ $section->id }}][content][{{ $key }}]" accept="image/jpeg,image/png,image/webp,image/gif">
                @elseif(($field['type'] ?? '') === 'select')
                    <select id="field-{{ $section->id }}-{{ $key }}" name="sections[{{ $section->id }}][content][{{ $key }}]">
                        @foreach($field['options'] ?? [] as $option => $label)<option value="{{ $option }}" @selected($value === $option)>{{ $label }}</option>@endforeach
                    </select>
                @elseif(in_array($field['type'] ?? '', ['textarea', 'richtext']))
                    <textarea id="field-{{ $section->id }}-{{ $key }}" name="sections[{{ $section->id }}][content][{{ $key }}]">{{ $value }}</textarea>
                @else
                    <input id="field-{{ $section->id }}-{{ $key }}" name="sections[{{ $section->id }}][content][{{ $key }}]" value="{{ $value }}">
                @endif
            </div>
        @endif
    @endforeach
@endif
