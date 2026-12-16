<div class="slug-autocomplete" data-slug-autocomplete data-input="{{ $inputId }}" data-search-url="{{ route('admin.slugs.index') }}">
    <div id="{{ $inputId }}Suggestions" class="slug-suggestions" role="listbox" aria-label="Matching page slugs" hidden></div>
</div>

@once
    <style>
        .slug-autocomplete { position: relative; }
        .slug-suggestions { position: absolute; top: 0; left: 0; right: 0; z-index: 50; max-height: 240px; overflow-y: auto; background: #fff; border: 1px solid #d1d5db; border-radius: 0.5rem; box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1); }
        .slug-suggestions[hidden] { display: none; }
        .slug-suggestions [role="option"] { padding: 0.65rem 0.75rem; color: #1f2937; cursor: pointer; overflow-wrap: anywhere; }
        .slug-suggestions [aria-selected="true"] { background: #eef2ff; color: #3730a3; }
    </style>
    <script src="{{ asset('js/slug-autocomplete.js') }}" defer></script>
@endonce
