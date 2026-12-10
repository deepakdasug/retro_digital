<?php

namespace App\Models;

use App\Models\Concerns\RendersCustomSectionSrcdoc;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndustrySection extends Model
{
    use HasFactory;
    use RendersCustomSectionSrcdoc;

    protected $fillable = [
        'industry_id',
        'section_type',
        'content',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'content' => 'array',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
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
