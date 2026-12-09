<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Point stored image references at the optimised WebP copies.
 *
 * The original JPEG/PNG files were up to 2.7 MB each and dominated LCP. A
 * matching .webp file exists for every path this migration rewrites, so it is
 * safe to run repeatedly and safe to skip when the file is missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rewrite('industries', ['hero_image', 'intro_image', 'spotlight_image', 'og_image']);
        $this->rewrite('services', ['image', 'og_image']);
    }

    public function down(): void
    {
        // Deliberately irreversible: the WebP files are the optimised source.
    }

    private function rewrite(string $table, array $columns): void
    {
        if (! DB::getSchemaBuilder()->hasTable($table)) {
            return;
        }

        DB::table($table)->orderBy('id')->get()->each(function ($row) use ($table, $columns) {
            $changes = [];

            foreach ($columns as $column) {
                $value = $row->{$column} ?? null;

                if (! is_string($value) || ! preg_match('/\.(jpe?g|png)$/i', $value)) {
                    continue;
                }

                $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $value);

                $diskPath = public_path($webp);
                if (! is_file($diskPath) && is_file(public_path('storage/' . ltrim($webp, '/')))) {
                    $diskPath = public_path('storage/' . ltrim($webp, '/'));
                }

                if (is_file($diskPath)) {
                    $changes[$column] = $webp;
                }
            }

            if ($changes !== []) {
                DB::table($table)->where('id', $row->id)->update($changes);
            }
        });
    }
};
