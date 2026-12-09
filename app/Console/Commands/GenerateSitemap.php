<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use App\Models\BlogPost;
use App\Models\Industry;
use App\Models\Service;
use App\Support\SeoCanonical;
use App\Support\SeoIndexing;
use Illuminate\Support\Str;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate {--path= : Write the sitemap to a specific path}';
    protected $description = 'Generate the sitemap.xml file dynamically';

    public function handle(): void
    {
        $path = $this->option('path') ?: storage_path('app/sitemap.xml');

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $appHost = is_string($appHost) ? strtolower($appHost) : null;

        $origin = rtrim((string) config('seo.canonical_url'), '/');
        $canonicalHost = parse_url($origin, PHP_URL_HOST);
        $localHosts = ['localhost', '127.0.0.1', '::1', '[::1]'];
        if (!$canonicalHost || in_array($canonicalHost, $localHosts, true)) {
            $origin = rtrim((string) config('app.url'), '/');
            $canonicalHost = $appHost;
        }
        $environmentHost = in_array($appHost, $localHosts, true) ? $canonicalHost : $appHost;

        if (SeoIndexing::shouldNoindex($environmentHost) || SeoIndexing::shouldNoindex($canonicalHost)) {
            Sitemap::create()->writeToFile($path);
            $this->info('An empty sitemap was generated because indexing is disabled for this host.');

            return;
        }

        $sitemap = Sitemap::create();

        foreach ([
            'home' => 1.0,
            'services.index' => 0.9,
            'industries.index' => 0.9,
            'about' => 0.6,
            'careers' => 0.4,
            'faqs' => 0.6,
            'blog' => 0.8,
            'contact.page' => 0.5,
        ] as $routeName => $priority) {
            $sitemap->add(Url::create($origin . route($routeName, [], false))->setPriority($priority));
        }

        Service::all()->each(function (Service $page) use ($sitemap, $origin): void {
            if (static::isNumericSlug($page->slug)) {
                return;
            }
            $url = $origin . route('webpages.show', ['section' => $page->page_section, 'slug' => $page->slug], false);
            $sitemap->add(Url::create($url)->setLastModificationDate($page->updated_at)->setPriority(0.75));
        });

        Industry::published()->get()->each(function (Industry $industry) use ($sitemap, $origin): void {
            if (static::isNumericSlug($industry->slug)) {
                return;
            }
            $fallback = $origin . route('industries.show', ['slug' => $industry->slug], false);
            $canonical = SeoCanonical::resolve($industry->canonical_url, $fallback);
            if (! SeoCanonical::usesSameHost($canonical, $fallback)) {
                return;
            }

            $sitemap->add(Url::create($canonical)
                ->setLastModificationDate($industry->updated_at)
                ->setPriority(0.75));
        });

        BlogPost::where('is_published', true)->get()
            ->each(function (BlogPost $post) use ($sitemap, $origin): void {
                if (static::isNumericSlug($post->slug)) {
                    return;
                }
                if (Str::contains(Str::lower($post->robots_meta ?? 'index, follow'), 'noindex')) {
                    return;
                }

                $fallback = $origin . route('blog.show', $post->slug, false);
                $canonical = SeoCanonical::resolve($post->canonical_url, $fallback);
                if (! SeoCanonical::usesSameHost($canonical, $fallback)) {
                    return;
                }

                $sitemap->add(Url::create($canonical)
                    ->setLastModificationDate($post->updated_at)
                    ->setPriority(0.6));
            });

        $sitemap->writeToFile($path);

        $this->info('Sitemap generated successfully at: ' . $path);
    }

    /**
     * Numeric-only slugs (e.g. /services/1) are never legitimate SEO URLs and
     * must never be advertised to search engines.
     */
    protected static function isNumericSlug(?string $slug): bool
    {
        return $slug === null || trim($slug) === '' || ctype_digit(trim($slug));
    }
}
