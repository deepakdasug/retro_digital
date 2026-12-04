<div class="seo-editor-content">
    <section class="seo-add-section">
        <div class="seo-add-section-heading">
            <span class="seo-add-section-icon"><i class="fa-solid fa-plus" aria-hidden="true"></i></span>
            <div>
                <h2>Add a section</h2>
                <p>Choose a layout, fill in its fields, preview it, then add it to the page.</p>
            </div>
        </div>
        <form id="add-section-form" action="{{ $storeUrl }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="seo-add-section-control-row seo-add-section-top-row">
                <div class="seo-add-section-layout">
                    <label for="add-section-type">Section layout</label>
                    <select id="add-section-type" name="section_type" data-layout-select aria-describedby="add-section-layout-recommendation" required>
                        <option value="" selected disabled>Choose a reusable section layout</option>
                        @foreach($templates as $type => $template)
                            @continue(!in_array($templateContext ?? 'services', $template['contexts'] ?? ['services', 'industries'], true))
                            <option value="{{ $type }}" title="{{ $template['recommendation'] ?? 'Use this layout for a focused page section.' }}" data-recommendation="{{ $template['recommendation'] ?? 'Use this layout for a focused page section.' }}">{{ str_replace(['SEO — ', 'SEO - '], '', $template['name']) }}</option>
                        @endforeach
                    </select>
                    <small id="add-section-layout-recommendation" class="seo-add-section-recommendation" data-layout-recommendation aria-live="polite">Hover over a layout for a quick recommendation.</small>
                </div>
                <button class="seo-section-preview-button seo-add-section-preview-button" type="button" data-preview-section data-preview-url="{{ $previewUrl }}" disabled>Preview layout</button>
            </div>
            <div class="seo-add-section-fields" data-add-section-fields hidden aria-live="polite"></div>
            <div class="seo-add-section-control-row seo-add-section-bottom-row">
                <div class="seo-add-section-order">
                    <label for="new-section-order">Insert at position</label>
                    <input id="new-section-order" type="number" name="sort_order" min="1" max="{{ $newSectionPosition }}" value="{{ old('sort_order', $newSectionPosition) }}" required>
                    <small>Choose 1–{{ $newSectionPosition }}. Existing sections shift down.</small>
                </div>
                <div class="seo-add-section-actions">
                    <button class="seo-editor-save" type="submit" disabled data-add-section-submit>Add section</button>
                </div>
            </div>
        </form>
    </section>
    <dialog class="seo-section-preview-dialog" data-section-preview-modal aria-labelledby="section-preview-title">
        <div class="seo-section-preview-dialog-header">
            <div>
                <h2 id="section-preview-title" data-section-preview-title>Section preview</h2>
                <p data-section-preview-position></p>
            </div>
            <button type="button" class="seo-section-preview-close" data-close-section-preview aria-label="Close preview">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="seo-section-preview-dialog-content" data-section-preview-content aria-live="polite">
            <p class="seo-editor-insertion-empty">Choose a layout, fill its fields, then preview it here.</p>
        </div>
    </dialog>
</div>
