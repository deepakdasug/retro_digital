<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slugs', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->timestamps();
        });

        DB::transaction(function (): void {
            foreach ([
                'blog_posts' => ['slug', 'render_page_slug'],
                'services' => ['slug'],
                'industries' => ['slug'],
                'faqs' => ['render_page_slug'],
            ] as $table => $columns) {
                foreach ($columns as $column) {
                    foreach (DB::table($table)->whereNotNull($column)->distinct()->pluck($column) as $value) {
                        $slug = trim($value);

                        if ($slug !== '') {
                            DB::table('slugs')->insertOrIgnore([
                                'slug' => $slug,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slugs');
    }
};
