<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['blog_posts', 'faqs'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->index(['render_page_slug', 'is_published']);
            });
        }
    }

    public function down(): void
    {
        foreach (['blog_posts', 'faqs'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropIndex(['render_page_slug', 'is_published']);
            });
        }
    }
};
