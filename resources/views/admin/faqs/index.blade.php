@extends('layouts.admin')

@section('title', 'FAQs - Retrotech Admin')
@section('page_heading', 'FAQs')

@section('admin-content')
    <div style="max-width: 1100px; margin: 0 auto;">
        <div class="admin-section-heading admin-blog-section-heading" style="margin-bottom: 2rem;">
            <div>
                <span class="admin-section-eyebrow">HELP CENTER CONTENT</span>
                <h2>Frequently Asked Questions</h2>
                <p>Manage answers to common questions shown to your website visitors.</p>
            </div>
            <a href="{{ route('admin.faqs.create') }}" class="admin-action-button" style="text-decoration:none;min-height:36px;padding:0.42rem 0.85rem;font-size:0.82rem;font-weight:600;border-radius:8px;gap:0.4rem;background:#27623c;border:1px solid #1f5030;box-shadow:0 1px 2px rgba(20,40,26,0.12);">
                <i class="fa-solid fa-plus" aria-hidden="true" style="margin:0;font-size:0.75rem;"></i><span>Add FAQ</span>
            </a>
        </div>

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
                                <strong>No FAQs yet</strong>
                                <span>Select “Add FAQ” to create your first answer.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $faqs->onEachSide(1)->links('admin.partials.pagination', ['label' => 'FAQs']) }}
    </div>
@endsection
