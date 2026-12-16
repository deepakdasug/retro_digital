<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            if (Schema::hasColumn('faqs', 'meta_title')) {
                $table->dropColumn('meta_title');
            }

            if (Schema::hasColumn('faqs', 'meta_description')) {
                $table->dropColumn('meta_description');
            }
        });
    }

    public function down(): void
    {
        Schema::table('faqs', function (Blueprint $table) {
            if (! Schema::hasColumn('faqs', 'meta_title')) {
                $table->string('meta_title')->nullable();
            }

            if (! Schema::hasColumn('faqs', 'meta_description')) {
                $table->text('meta_description')->nullable();
            }
        });
    }
};
