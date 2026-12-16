<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['faqs', 'industries', 'industry_sections', 'services_sections'] as $name) {
            if (Schema::hasColumn($name, 'sort_order')) {
                Schema::table($name, function (Blueprint $table) {
                    $table->renameColumn('sort_order', 'view_order');
                });
            }
        }

        foreach (['industry_sections' => 'industry_id', 'services_sections' => 'service_id'] as $name => $foreignKey) {
            if (Schema::hasIndex($name, $name.'_'.$foreignKey.'_sort_order_index')) {
                // Rebuild the same index: older MariaDB versions cannot rename indexes.
                if (! Schema::hasIndex($name, $name.'_'.$foreignKey.'_view_order_index')) {
                    Schema::table($name, function (Blueprint $table) use ($foreignKey) {
                        $table->index([$foreignKey, 'view_order']);
                    });
                }
                Schema::table($name, function (Blueprint $table) use ($name, $foreignKey) {
                    $table->dropIndex($name.'_'.$foreignKey.'_sort_order_index');
                });
            }
        }

        if (! Schema::hasColumn('blog_posts', 'view_order')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->unsignedInteger('view_order')->default(0);
            });
        }
        if (! Schema::hasIndex('blog_posts', 'blog_posts_render_page_slug_is_published_view_order_index')) {
            Schema::table('blog_posts', function (Blueprint $table) {
                $table->index(['render_page_slug', 'is_published', 'view_order']);
            });
        }
    }

    public function down(): void
    {
        Schema::table('blog_posts', function (Blueprint $table) {
            $table->dropIndex(['render_page_slug', 'is_published', 'view_order']);
            $table->dropColumn('view_order');
        });

        foreach (['faqs', 'industries', 'industry_sections', 'services_sections'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->renameColumn('view_order', 'sort_order');
            });
        }

        foreach (['industry_sections' => 'industry_id', 'services_sections' => 'service_id'] as $name => $foreignKey) {
            Schema::table($name, function (Blueprint $table) use ($foreignKey) {
                $table->index([$foreignKey, 'sort_order']);
            });
            Schema::table($name, function (Blueprint $table) use ($name, $foreignKey) {
                $table->dropIndex($name.'_'.$foreignKey.'_view_order_index');
            });
        }
    }
};
