<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('content_order_locks', function (Blueprint $table) {
            $table->string('content_type', 32)->primary();
        });
        DB::table('content_order_locks')->insert([
            ['content_type' => 'blog_posts'],
            ['content_type' => 'faqs'],
        ]);

        DB::transaction(function (): void {
            DB::table('content_order_locks')->orderBy('content_type')->lockForUpdate()->get();
            foreach (['blog_posts', 'faqs'] as $table) {
                // Null and blank targets share the same unassigned sequence.
                DB::table($table)->where('render_page_slug', '')->update(['render_page_slug' => null]);
                $query = DB::table($table);
                if ($table === 'faqs') {
                    $query->whereNull('deleted_at');
                }
                foreach ((clone $query)->distinct()->pluck('render_page_slug') as $slug) {
                    $records = (clone $query)->where('render_page_slug', $slug)->orderBy('view_order');
                    if ($table === 'blog_posts') {
                        $records->orderByDesc('published_at')->orderByDesc('id');
                    } else {
                        $records->orderBy('id');
                    }
                    foreach ($records->get(['id', 'view_order']) as $index => $record) {
                        if ((int) $record->view_order !== $index + 1) {
                            DB::table($table)->where('id', $record->id)->update(['view_order' => $index + 1]);
                        }
                    }
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_order_locks');
        // Keep normalized positions rather than restoring duplicates and gaps.
    }
};
