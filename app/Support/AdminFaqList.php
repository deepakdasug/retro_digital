<?php

namespace App\Support;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminFaqList
{
    public static function data(Request $request): array
    {
        $dashboard = $request->routeIs('admin.dashboard');
        $filters = array_filter(
            $request->only('faq_search', 'faq_page_slug', 'faq_status'),
            static fn ($value) => is_string($value) && $value !== ''
        );

        // Keep Draft selectable even when every current FAQ is published.
        $statuses = Faq::query()->distinct()->orderByDesc('is_published')->pluck('is_published')
            ->push(false)
            ->mapWithKeys(fn (bool $published) => [($published ? 'published' : 'draft') => $published]);

        $query = Faq::ordered();
        if (isset($filters['faq_status'])) {
            if ($statuses->has($filters['faq_status'])) {
                $query->where('is_published', $statuses->get($filters['faq_status']));
            } else {
                unset($filters['faq_status']);
            }
        }
        if (isset($filters['faq_page_slug'])) {
            $query->where('render_page_slug', $filters['faq_page_slug']);
        }
        if (isset($filters['faq_search'])) {
            $term = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['faq_search']);
            $query->where(function (Builder $matches) use ($term) {
                foreach (['question', 'answer', 'category', 'subcategory'] as $column) {
                    $matches->orWhereRaw("{$column} LIKE ? ESCAPE '!'", ["%{$term}%"]);
                }
            });
        }

        return [
            'faqs' => $query->paginate(10, ['*'], $dashboard ? 'faqs_page' : 'page')
                ->appends($dashboard ? ['tab' => 'faqs'] + $filters : $filters),
            'faqFilters' => $filters,
            'faqStatuses' => $statuses->keys(),
        ];
    }
}
