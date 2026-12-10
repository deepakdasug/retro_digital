@if($paginator->hasPages())
    @once
        @push('styles')
            <style>
                .admin-pagination { display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap; margin-top:1rem; color:#64748b; font-size:.82rem; }
                .admin-pagination-pages { display:flex; align-items:center; gap:.35rem; flex-wrap:wrap; }
                .admin-pagination-pages a, .admin-pagination-pages span { display:inline-flex; align-items:center; justify-content:center; min-width:34px; height:34px; padding:0 .55rem; border:1px solid #cfe0d3; border-radius:8px; background:#fff; color:#24412e; font-weight:600; text-decoration:none; }
                .admin-pagination-pages a:hover, .admin-pagination-pages a:focus-visible { background:#eaf3ec; border-color:#398158; }
                .admin-pagination-pages [aria-current="page"] { background:#27623c; border-color:#1f5030; color:#fff; }
                .admin-pagination-pages [aria-disabled="true"] { background:#f8faf8; border-color:#e2eae2; color:#94a3b8; }
            </style>
        @endpush
    @endonce
    <nav class="admin-pagination" aria-label="{{ $label }} pagination">
        <span>Showing <strong>{{ $paginator->firstItem() ?? 0 }}</strong>–<strong>{{ $paginator->lastItem() ?? 0 }}</strong> of <strong>{{ $paginator->total() }}</strong> {{ $label }}</span>
        <div class="admin-pagination-pages">
            @if($paginator->onFirstPage())
                <span aria-disabled="true" aria-label="Previous page"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
            @endif
            @foreach($elements as $element)
                @if(is_string($element))
                    <span aria-disabled="true">{{ $element }}</span>
                @else
                    @foreach($element as $page => $url)
                        @if($page === $paginator->currentPage())
                            <span aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
            @if($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
            @else
                <span aria-disabled="true" aria-label="Next page"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></span>
            @endif
        </div>
    </nav>
@endif
