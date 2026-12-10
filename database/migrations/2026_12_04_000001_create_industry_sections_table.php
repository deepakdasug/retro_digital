<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('industry_sections')) {
            Schema::create('industry_sections', function (Blueprint $table) {
                $table->id();
                $table->foreignId('industry_id')->constrained('industries')->cascadeOnDelete();
                $table->string('section_type');
                $table->json('content')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['industry_id', 'sort_order']);
            });
        }

        if (Schema::hasTable('industries') && ! Schema::hasColumn('industries', 'section_order')) {
            Schema::table('industries', function (Blueprint $table) {
                $table->json('section_order')->nullable()->after('cta_whatsapp_link');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('industries') && Schema::hasColumn('industries', 'section_order')) {
            Schema::table('industries', function (Blueprint $table) {
                $table->dropColumn('section_order');
            });
        }

        Schema::dropIfExists('industry_sections');
    }
};
