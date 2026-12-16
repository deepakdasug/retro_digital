<?php

use App\Support\SitemapCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            // Article slugs have already been preserved by the preceding migration.
            DB::table('faqs')
                ->where('model_type', 'blog')
                ->whereIn('model_id', DB::table('blog_posts')->select('id'))
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now(), 'updated_at' => now()]);

            DB::table('blog_posts')->delete();
        });

        SitemapCache::flush();
    }

    public function down(): void
    {
        // This one-time content cleanup cannot restore deleted articles.
    }
};
