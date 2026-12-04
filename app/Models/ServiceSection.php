<?php

namespace App\Models;

use App\Models\Concerns\RendersCustomSectionSrcdoc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceSection extends Model
{
    use HasFactory;
    use RendersCustomSectionSrcdoc;

    protected $table = 'services_sections';   // 👈 THIS LINE

    protected $fillable = [
        'service_id',
        'section_type',
        'content',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'content'    => 'array',
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public static function excludedLayoutTypes(string $pageSection): array
    {
        return $pageSection === 'services'
            ? ['seo_proof', 'seo_technical', 'industry_hero']
            : ['industry_hero'];
    }

    public function scopeForPageLayout(Builder $query, string $pageSection): Builder
    {
        return $query->whereNotIn('section_type', self::excludedLayoutTypes($pageSection));
    }
}
