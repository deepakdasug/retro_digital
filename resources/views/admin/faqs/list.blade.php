<div class="admin-section-heading admin-blog-section-heading">
  <div>
    <span class="admin-section-eyebrow">HELP CENTER CONTENT</span>
    <h2>Frequently Asked Questions</h2>
    <p>Manage answers to common questions shown to your website visitors.</p>
  </div>
  <div style="display:flex; align-items:center; gap:0.75rem;">
    <span class="admin-section-total">
      <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
      {{ $faqs->total() }} {{ $faqFilters ? Str::plural('match', $faqs->total()) : 'total' }}
    </span>
    @can('faqs.create')
    <a href="{{ route('admin.faqs.create') }}" class="admin-action-button" aria-label="Add FAQ" title="Add FAQ" style="min-height:36px;padding:0.42rem 0.85rem;font-size:0.82rem;font-weight:600;border-radius:8px;gap:0.4rem;background:#27623c;border:1px solid #1f5030;box-shadow:0 1px 2px rgba(20,40,26,0.12);"><i class="fa-solid fa-plus" aria-hidden="true" style="margin:0;font-size:0.75rem;"></i><span>Add FAQ</span></a>
    @endcan
  </div>
</div>

<form class="admin-faq-filters" method="GET" action="{{ url()->current() }}" role="search" aria-label="Filter FAQs">
  @if(request()->routeIs('admin.dashboard'))
    <input type="hidden" name="tab" value="faqs">
  @endif
  <div class="admin-faq-search">
    <label for="faq-search">Search FAQs</label>
    <input type="search" id="faq-search" name="faq_search" value="{{ $faqFilters['faq_search'] ?? '' }}"
           placeholder="Search questions or answers" maxlength="255">
  </div>
  <div>
    <label for="faq-page-slug">Category</label>
    <input type="text" id="faq-page-slug" name="faq_page_slug" value="{{ $faqFilters['faq_page_slug'] ?? '' }}"
           placeholder="Enter category" maxlength="255" autocomplete="off">
    @include('admin.partials.slug-options', ['inputId' => 'faq-page-slug'])
  </div>
  <div>
    <label for="faq-status">Status</label>
    <select id="faq-status" name="faq_status">
      <option value="" disabled hidden @selected(!isset($faqFilters['faq_status']))>Select status</option>
      @foreach($faqStatuses as $status)
        <option value="{{ $status }}" @selected(($faqFilters['faq_status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
      @endforeach
    </select>
  </div>
  <div class="admin-faq-actions">
    <button type="submit" class="admin-action-button">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Search
    </button>
    <a class="admin-secondary-button" href="{{ request()->routeIs('admin.dashboard') ? route('admin.dashboard', ['tab' => 'faqs']) : route('admin.faqs.index') }}">Clear</a>
  </div>
</form>

<div class="admin-table-scroll">
  <table class="admin-data-table">
    <thead>
      <tr>
        <th>Question</th>
        <th>Category</th>
        <th>Status</th>
        <th>Updated</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($faqs as $faq)
        <tr>
          <td><strong>{{ $faq->question }}</strong></td>
          <td><span class="admin-service-tag">{{ $faq->category ?: 'Uncategorized' }}</span></td>
          <td>
            <span class="admin-status-badge {{ $faq->is_published ? '' : 'is-draft' }}">
              <span></span>{{ $faq->is_published ? 'Published' : 'Draft' }}
            </span>
          </td>
          <td>
            <strong class="admin-date-primary">{{ $faq->updated_at?->format('M d, Y') ?? '—' }}</strong>
            <span class="admin-date-secondary">{{ $faq->updated_at?->diffForHumans() }}</span>
          </td>
          <td>
            <div class="ind-actions-dropdown" data-ind-actions>
              <button type="button" class="ind-actions-trigger" data-ind-actions-toggle aria-haspopup="true" aria-expanded="false" aria-label="Actions for FAQ: {{ $faq->question }}" title="Actions">
                <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
              </button>
              <div class="ind-actions-menu" data-ind-actions-menu role="menu" hidden>
                @can('faqs.edit')
                  <a href="{{ route('admin.faqs.edit', $faq) }}" class="ind-actions-item is-accent" role="menuitem" aria-label="Edit FAQ: {{ $faq->question }}"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i><span>Edit</span></a>
                @endcan
                @can('faqs.delete')
                  <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST" onsubmit="return confirm('Delete this FAQ? This cannot be undone.');" class="ind-actions-form">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ind-actions-item is-danger" role="menuitem" aria-label="Delete FAQ: {{ $faq->question }}"><i class="fa-regular fa-trash-can" aria-hidden="true"></i><span>Delete</span></button>
                  </form>
                @endcan
              </div>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" class="admin-table-empty">
            <span class="admin-empty-icon"><i class="fa-regular fa-circle-question"></i></span>
            @if($faqFilters)
              <strong>No matching FAQs</strong>
              <span>Try another search or clear the filters.</span>
            @else
              <strong>No FAQs yet</strong>
              @can('faqs.create')
                <span>Select "Add FAQ" to create your first answer.</span>
              @endcan
            @endif
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

{{ $faqs->onEachSide(1)->links('admin.partials.pagination', ['label' => 'FAQs']) }}
