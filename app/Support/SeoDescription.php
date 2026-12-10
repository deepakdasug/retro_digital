<?php

namespace App\Support;

use Illuminate\Support\Str;

class SeoDescription
{
    public static function text(?string $value): string
    {
        $text = preg_replace('~<(script|style)\b[^>]*>.*?</\1>~is', ' ', $value ?? '');
        $text = preg_replace('/<\/(?:p|div|li|h[1-6])>|<br\s*\/?>/i', ' ', $text);
        return Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function resolve(?string $override, string $fallback, ?string ...$sources): string
    {
        $description = self::text($override);
        if ($description !== '') {
            return $description;
        }

        foreach ($sources as $source) {
            $text = self::text($source);
            if ($text !== '') {
                return Str::limit($text, 160, '…', preserveWords: true);
            }
        }

        return $fallback;
    }
}
