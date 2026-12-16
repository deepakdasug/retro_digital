<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['faqs', 'blog_posts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('render_page_slug')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['faqs', 'blog_posts'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('render_page_slug');
            });
        }
    }
};
