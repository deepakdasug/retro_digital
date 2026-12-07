@extends('layouts.admin')

@section('title', 'Industries - Retrotech Admin')
@section('page_heading', 'Industries')

@section('admin-content')
    <div class="admin-section-heading" style="margin-bottom: 1.5rem;">
        <div>
            <span class="admin-section-eyebrow">SHARED INDUSTRY LAYOUT</span>
            <h2>Industries Management</h2>
            <p>All industry pages share the unified <code>industries.layout</code> design with dynamic data from the <code>industries</code> table.</p>
        </div>
        @can('industries.create')
        <a href="{{ route('admin.industries.create') }}" class="admin-action-button" style="text-decoration:none;min-height:36px;padding:0.42rem 0.85rem;font-size:0.82rem;font-weight:600;border-radius:8px;gap:0.4rem;background:#27623c;border:1px solid #1f5030;box-shadow:0 1px 2px rgba(20,40,26,0.12);">
            <i class="fa-solid fa-plus" aria-hidden="true" style="margin:0;font-size:0.75rem;"></i><span>Add Industry</span>
        </a>
        @endcan
    </div>

    <div class="admin-table-scroll">
        <table class="admin-data-table">
            <thead>
                <tr>
                    <th>Industry</th>
                    <th>URL Slug</th>
                    <th>Order</th>
                    <th>Status</th>
                    <th>Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($industries as $industry)
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:0.65rem;">
                                <span style="width:34px; height:34px; border-radius:8px; background:#eaf6ec; color:#2f6f46; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                                    <i class="{{ $industry->icon ?: 'fa-solid fa-industry' }}" aria-hidden="true"></i>
                                </span>
                                <div>
                                    <strong>{{ $industry->name }}</strong>
                                    @if($industry->short_description)
                                        <span style="display:block; font-size:0.8rem; color:#64748b; max-width:340px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">{{ $industry->short_description }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td><code>/who-we-serve/{{ $industry->slug }}</code></td>
                        <td>{{ $industry->sort_order }}</td>
                        <td>
                            <span class="admin-status-badge {{ $industry->is_published ? '' : 'is-draft' }}">
                                <span></span>{{ $industry->is_published ? 'Published' : 'Draft' }}
                            </span>
                        </td>
                        <td>
                            <strong class="admin-date-primary">{{ $industry->updated_at?->format('M d, Y') ?? '—' }}</strong>
                            <span class="admin-date-secondary">{{ $industry->updated_at?->diffForHumans() }}</span>
                        </td>
                        <td>
                            <div class="ind-actions-dropdown" data-ind-actions>
                                <button type="button" class="ind-actions-trigger" data-ind-actions-toggle aria-haspopup="true" aria-expanded="false" aria-label="Actions for {{ $industry->name }}" title="Actions">
                                    <i class="fa-solid fa-ellipsis-vertical" aria-hidden="true"></i>
                                </button>
                                <div class="ind-actions-menu" data-ind-actions-menu role="menu" hidden>
                                    @if($industry->is_published)
                                        <a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" target="_blank" rel="noopener" class="ind-actions-item" role="menuitem"><i class="fa-regular fa-eye" aria-hidden="true"></i><span>View</span></a>
                                    @endif
                                    @can('industries.edit')
                                        <a href="{{ route('admin.industries.edit', $industry) }}" class="ind-actions-item" role="menuitem"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i><span>Settings</span></a>
                                        <a href="{{ route('admin.industries.editor', $industry) }}" class="ind-actions-item is-accent" role="menuitem"><i class="fa-solid fa-layer-group" aria-hidden="true"></i><span>Sections</span></a>
                                    @endcan
                                    @can('industries.delete')
                                        <form action="{{ route('admin.industries.destroy', $industry) }}" method="POST" onsubmit="return confirm('Delete this industry page? This cannot be undone.');" class="ind-actions-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ind-actions-item is-danger" role="menuitem"><i class="fa-regular fa-trash-can" aria-hidden="true"></i><span>Delete</span></button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="admin-table-empty">
                            <strong>No industries found</strong>
                            <span>Select “Add Industry” or run <code>IndustrySeeder</code> to populate industry pages.</span>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($industries->hasPages())
        <div style="margin-top: 1.5rem;">
            {{ $industries->onEachSide(1)->links('admin.partials.pagination', ['label' => 'Industries']) }}
        </div>
    @endif
@endsection
