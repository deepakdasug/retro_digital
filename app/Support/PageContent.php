<?php

namespace App\Support;

use App\Models\BlogPost;
use App\Models\Faq;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class PageContent
{
    public const MIN_POSTS = 3;

    public static function slug(): string
    {
        $route = request()->route();
        $slug = $route?->parameter('slug') ?? $route?->parameter('service') ?? $route?->parameter('industry');

        if ($slug instanceof Model) {
            return (string) $slug->getAttribute('slug');
        }

        $path = trim(request()->path(), '/');

        return is_string($slug) ? $slug : ($path === '' ? 'home' : basename($path));
    }

    public static function postsQuery(): Builder
    {
        return BlogPost::where('is_published', true)->where('render_page_slug', self::slug());
    }

    public static function faqsQuery(): Builder
    {
        return Faq::published()->where('render_page_slug', self::slug())->ordered();
    }

    public static function faqs(): Collection
    {
        return self::remember('faqs', fn () => self::faqsQuery()
            ->get(['id', 'question', 'answer', 'category', 'subcategory', 'is_featured', 'view_order']));
    }

    public static function posts(): Collection
    {
        return self::remember('posts', fn () => self::postsQuery()
            ->select(['id', 'title', 'slug', 'excerpt', 'image_path', 'category', 'published_at', 'reading_time'])
            ->selectRaw("CASE WHEN COALESCE(excerpt, '') = '' THEN content_blocks END AS content_blocks")
            ->orderBy('view_order')->latest('published_at')->orderByDesc('id')->limit(3)->get());
    }

    private static function remember(string $type, callable $load): Collection
    {
        $key = 'page_content.'.$type.'.'.self::slug();
        if (! request()->attributes->has($key)) {
            request()->attributes->set($key, $load());
        }

        return request()->attributes->get($key);
    }

    public static function faqItems(): array
    {
        return self::faqs()->map(fn (Faq $faq) => [
            'question' => $faq->question,
            'answer' => $faq->answer,
            'title' => $faq->question,
            'description' => $faq->answer,
            'category' => $faq->category,
        ])->all();
    }

    public static function blogItems(): array
    {
        if (self::posts()->count() < self::MIN_POSTS) {
            return [];
        }

        return self::posts()->map(fn (BlogPost $post) => [
            'title' => $post->title,
            'excerpt' => $post->excerpt,
            'image' => $post->image_url,
            'link' => route('blog.show', $post->slug),
            'category' => $post->category,
            'date' => $post->published_at?->format('M d, Y'),
            'read_time' => $post->reading_time ? $post->reading_time.' min read' : null,
        ])->all();
    }
}
