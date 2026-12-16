<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('slugs', function (Blueprint $table) {
            $table->string('category')->default('page')->index();
        });

        DB::transaction(function (): void {
            $pages = [
                'home' => 'home',
                'about-us' => 'about',
                'careers' => 'careers',
                'faqs' => 'faq',
                'blog' => 'blog',
                'contact' => 'contact',
                'contact-us' => 'contact',
                'privacy-policy' => 'privacy-policy',
                'terms-and-conditions' => 'terms-and-conditions',
                'services' => 'service',
                'who-we-serve' => 'industry',
                'industries' => 'industry',
            ];

            foreach (DB::table('services')->get(['slug', 'page_section']) as $page) {
                $pages[$page->slug] = match ($page->page_section) {
                    'services' => 'service',
                    'insights' => 'insight',
                    default => 'page',
                };
            }
            foreach (DB::table('industries')->pluck('slug') as $slug) {
                $pages[$slug] = 'industry';
            }

            foreach ($pages as $slug => $category) {
                DB::table('slugs')->insertOrIgnore([
                    'slug' => $slug,
                    'category' => $category,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('slugs')->where('slug', $slug)->update([
                    'category' => $category,
                    'updated_at' => now(),
                ]);
            }

            // These article slugs were archived before the articles were deleted.
            $contentSlugs = collect([
                'the-future-of-it-asset-disposition-why-circular-economy-matters',
                'complete-guide-enterprise-itad-2026',
                'nist-800-88-vs-dod-5220-data-destruction-standards',
                'best-practices-data-center-decommissioning',
                'hard-drive-shredding-vs-degaussing-methods',
                'corporate-ewaste-compliance-global-standards',
                'maximizing-residual-value-it-hardware-remarketing',
                'building-secure-apis-enterprise-architecture',
                'custom-crm-vs-off-the-shelf-saas-scaleups',
                'multi-tenant-saas-architecture-database-patterns',
                'modern-web-development-performance-core-web-vitals',
            ]);
            foreach ([
                'blog_posts' => ['slug', 'render_page_slug'],
                'faqs' => ['render_page_slug'],
            ] as $table => $columns) {
                foreach ($columns as $column) {
                    $contentSlugs = $contentSlugs->merge(DB::table($table)->whereNotNull($column)->pluck($column));
                }
            }

            DB::table('slugs')
                ->whereIn('slug', $contentSlugs->map(fn ($slug) => trim($slug))->unique()->all())
                ->whereNotIn('slug', array_keys($pages))
                ->delete();
        });
    }

    public function down(): void
    {
        Schema::table('slugs', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });

        // Removed article/FAQ registry entries are not restored.
    }
};
