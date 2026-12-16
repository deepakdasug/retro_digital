<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // /contact is the actual page; /contact-us is only a redirect alias.
        DB::table('slugs')->where('slug', 'contact-us')->delete();
    }

    public function down(): void
    {
        // Do not restore duplicate redirect suggestions.
    }
};
