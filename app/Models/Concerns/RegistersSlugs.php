<?php

namespace App\Models\Concerns;

use App\Models\BlogPost;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Models\Slug;
use Illuminate\Database\Eloquent\Model;

trait RegistersSlugs
{
    public static function bootRegistersSlugs(): void
    {
        static::saved(function (Model $model): void {
            $category = match (true) {
                $model instanceof Faq => 'faq',
                $model instanceof BlogPost => 'article',
                $model instanceof Industry => 'industry',
                $model instanceof Service => match ($model->page_section) {
                    'services' => 'service',
                    'insights' => 'insight',
                    default => 'page',
                },
            };

            foreach (['slug', 'render_page_slug'] as $attribute) {
                $pageCategoryChanged = $model instanceof Service && $attribute === 'slug' && $model->wasChanged('page_section');
                if (! $model->wasRecentlyCreated && ! $model->wasChanged($attribute) && ! $pageCategoryChanged) {
                    continue;
                }

                $value = trim((string) ($model->getAttributes()[$attribute] ?? ''));

                if ($value !== '') {
                    if ($attribute === 'slug' && ($model instanceof Service || $model instanceof Industry)) {
                        Slug::on($model->getConnectionName())->updateOrCreate(
                            ['slug' => $value],
                            ['category' => $category]
                        );

                        continue;
                    }

                    // A reference to an existing page must not change its category.
                    Slug::on($model->getConnectionName())->firstOrCreate(
                        ['slug' => $value],
                        ['category' => $category]
                    );
                }
            }
        });
    }
}
