<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndustrySection extends Model
{
    protected $fillable = [
        'industry_id',
        'section_type',
        'content',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'content' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public static function availableTemplates(): array
    {
        $templates = config('section_templates', []);
        unset($templates['custom']);

        return $templates;
    }

    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }
}
