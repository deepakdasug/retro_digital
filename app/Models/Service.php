<?php

namespace App\Models;

use App\Support\ImageUrl;
use App\Support\SeoDescription;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory, Concerns\RegistersSlugs;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Support\SitemapCache::flush());
        static::deleted(fn () => \App\Support\SitemapCache::flush());
    }

    protected $fillable = [
        'slug',
        'page_section',
        'title',
        'icon',
        'image',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'og_image',
        'schema_markup',
    ];

    public function seoDescription(): string
    {
        $override = SeoDescription::text($this->meta_description);
        if ($override !== '') {
            return $override;
        }

        $summary = $this->page_section === 'services'
            ? collect(config('service_catalog'))->pluck('items')->collapse()->firstWhere('slug', $this->slug)['summary'] ?? null
            : null;
        $name = $this->title ?: $this->display_name;
        $fallback = "Explore {$name} with Retrotech Digital and contact our team about your project.";
        // Use the same published sections as the public page when there is no catalog entry.
        $intro = null;
        if (!$summary && !SeoDescription::text($this->short_description)) {
            $sections = $this->relationLoaded('sections') ? $this->sections
                : $this->sections()->where('is_active', true)->forPageLayout($this->page_section)->get();
            foreach ($sections as $section) {
                if (!$section->is_active || in_array($section->section_type, ServiceSection::excludedLayoutTypes($this->page_section), true)) {
                    continue;
                }
                foreach (['subtitle', 'description', 'body', 'intro', 'text'] as $key) {
                    $value = $section->content[$key] ?? null;
                    if (is_string($value) && SeoDescription::text($value) !== '') {
                        $intro = $value;
                        break 2;
                    }
                }
            }
        }

        return SeoDescription::resolve(null, $fallback, $this->short_description, $summary, $intro);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(ServiceSection::class)
            ->orderBy('view_order');
    }

    /**
     * Short, human-readable webpage name for admin listings.
     */
    public function getDisplayNameAttribute(): string
    {
        $names = [
            'seo-services' => 'SEO Services',
            'social-media-marketing' => 'Social Media Marketing',
            'video-marketing' => 'Video Marketing',
            'paid-marketing' => 'Paid Marketing',
            'email-marketing' => 'Email Marketing',
            'content-marketing' => 'Content Marketing',
            'orm-services' => 'ORM Services',
            'web-development' => 'Web Development',
            'mobile-app-development' => 'Mobile App Development',
            'custom-application' => 'Custom Application',
            'salesforce-erpnext-services' => 'Salesforce & ERPNext',
            'saas-application' => 'SaaS Application',
            'api-development' => 'API Development',
            'software-development' => 'Software Development',
            'whatsapp-integration' => 'WhatsApp Integration',
        ];

        return $names[$this->slug] ?? Str::headline($this->slug);
    }

    /**
     * Resolve a service image path or URL using the current request host for stored uploads.
     */
    public static function resolveImageUrl(?string $value, ?string $fallback = null): ?string
    {
        $resolved = ImageUrl::resolve($value, $fallback);
        if ($resolved === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if (
            $trimmed !== ''
            && preg_match('#^(?:https?:)?//#i', $trimmed) !== 1
            && ! str_starts_with(strtolower($trimmed), 'data:image/')
        ) {
            $path = str_replace('\\', '/', $trimmed);
            $path = preg_replace('#/+#', '/', $path) ?? $path;
            $path = preg_replace('#^(?:\./)+#', '', $path) ?? $path;
            $path = ltrim($path, '/');

            if (str_starts_with($path, 'services/') && ! is_file(public_path($path))) {
                return asset('storage/' . $path);
            }
        }

        return $resolved;
    }
}
