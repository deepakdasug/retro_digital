<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            // Public pages defined in routes/web.php, including redirect aliases.
            // The root URL (/) uses "home" in render_page_slug fields.
            $slugs = collect([
                'home',
                'about-us',
                'careers',
                'faqs',
                'blog',
                'contact',
                'contact-us',
                'privacy-policy',
                'terms-and-conditions',
                'services',
                'who-we-serve',
                'industries',
            ]);

            foreach (['services', 'industries', 'blog_posts'] as $table) {
                $slugs = $slugs->merge(DB::table($table)->pluck('slug'));
            }

            foreach ($slugs->map(fn ($slug) => trim((string) $slug))->filter()->unique() as $slug) {
                DB::table('slugs')->insertOrIgnore([
                    'slug' => $slug,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        // Preserve registry values that may now be used by articles or FAQs.
    }
};
