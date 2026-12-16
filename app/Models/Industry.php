<?php

namespace App\Models;

use App\Support\ImageUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Industry extends Model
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

    public const BUILTIN_SECTIONS = [
        'hero',
        'intro',
        'features',
        'reasons',
        'spotlight',
        'faq',
        'cta',
    ];

    protected $fillable = [
        'name',
        'slug',
        'icon',
        'short_description',
        'description',
        'hero_eyebrow',
        'hero_title',
        'hero_description',
        'hero_image',
        'hero_cta_text',
        'hero_cta_link',
        'hero_secondary_text',
        'hero_secondary_link',
        'hero_index_label',
        'intro_eyebrow',
        'intro_heading',
        'intro_description',
        'intro_link_text',
        'intro_link_url',
        'intro_image',
        'intro_note_title',
        'intro_note_text',
        'features_eyebrow',
        'features_heading',
        'features_description',
        'features',
        'reasons_eyebrow',
        'reasons_heading',
        'reasons_description',
        'reasons',
        'spotlight_eyebrow',
        'spotlight_heading',
        'spotlight_description',
        'spotlight_image',
        'faq_eyebrow',
        'faq_heading',
        'faq_description',
        'faqs',
        'cta_eyebrow',
        'cta_heading',
        'cta_description',
        'cta_primary_text',
        'cta_primary_link',
        'cta_whatsapp_text',
        'cta_whatsapp_link',
        'section_order',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'og_image',
        'schema_markup',
        'is_published',
        'view_order',
    ];

    protected $casts = [
        'features' => 'array',
        'reasons' => 'array',
        'faqs' => 'array',
        'section_order' => 'array',
        'is_published' => 'boolean',
        'view_order' => 'integer',
    ];

    public function seoDescription(): string
    {
        return \App\Support\SeoDescription::resolve(
            $this->meta_description,
            "Explore software development and digital marketing services for {$this->name} businesses from Retrotech Digital.",
            $this->short_description, $this->hero_description, $this->intro_description, $this->description
        );
    }

    public function sections(): HasMany
    {
        return $this->hasMany(IndustrySection::class)->orderBy('view_order')->orderBy('id');
    }

    /**
     * Resolve the normalized display order of built-in and added section tokens.
     * Tokens use "builtin:<key>" for core sections and "section:<id>" for added sections.
     */
    public function orderedSectionTokens(): array
    {
        $builtinTokens = array_map(fn (string $key) => 'builtin:' . $key, self::BUILTIN_SECTIONS);
        $addedSections = $this->relationLoaded('sections') ? $this->sections : $this->sections()->get();
        $addedTokens = $addedSections->map(fn (IndustrySection $section) => 'section:' . $section->id)->all();
        $validLookup = array_flip(array_merge($builtinTokens, $addedTokens));

        $ordered = [];
        $seen = [];
        foreach (is_array($this->section_order) ? $this->section_order : [] as $token) {
            if (! is_string($token) || ! isset($validLookup[$token]) || isset($seen[$token])) {
                continue;
            }
            $ordered[] = $token;
            $seen[$token] = true;
        }

        foreach (array_merge($builtinTokens, $addedTokens) as $token) {
            if (! isset($seen[$token])) {
                $ordered[] = $token;
                $seen[$token] = true;
            }
        }

        return $ordered;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('view_order')->orderBy('name');
    }

    /**
     * Resolve an industry image path or URL using the current request host for stored uploads.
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

            if (str_starts_with($path, 'industries/') && ! is_file(public_path($path))) {
                return asset('storage/' . $path);
            }
        }

        return $resolved;
    }
}
