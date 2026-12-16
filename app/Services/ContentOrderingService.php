<?php

namespace App\Services;

use App\Exceptions\ContentOrderingCancelled;
use App\Models\Faq;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Query\Builder;
use Throwable;

class ContentOrderingService
{
    public function save(Model $model, Closure $persist): bool
    {
        try {
            return $this->transaction($model, function () use ($model, $persist): bool {
                $this->lock($model);
                $stored = $model->exists ? $this->stored($model) : null;
                $oldSlug = $stored?->render_page_slug;
                $newSlug = trim((string) $model->getAttribute('render_page_slug'));
                $newSlug = $newSlug === '' ? null : $newSlug;
                $oldActive = $stored && (! $model instanceof Faq || $stored->deleted_at === null);
                $newActive = ! $model instanceof Faq || $model->getAttribute('deleted_at') === null;
                $requested = (int) $model->getAttribute('view_order');

                // Compare against the locked database row, not a potentially stale model.
                if ($stored) {
                    $model->setAttribute('view_order', $stored->view_order);
                    $model->syncOriginalAttribute('view_order');
                    $model->setAttribute('render_page_slug', $oldSlug);
                    $model->syncOriginalAttribute('render_page_slug');
                }
                $model->setAttribute('render_page_slug', $newSlug);

                if ($oldActive && (! $newActive || $oldSlug !== $newSlug)) {
                    $this->siblings($model, $oldSlug)
                        ->where('view_order', '>', $stored->view_order)
                        ->decrement('view_order', 1, ['updated_at' => now()]);
                }

                if ($newActive) {
                    $siblings = $this->siblings($model, $newSlug);
                    // A locking read sees current rows even when an outer transaction
                    // already opened an older repeatable-read snapshot.
                    $lastPosition = (clone $siblings)->lockForUpdate()->pluck($model->getKeyName())->count() + 1;
                    // Blank/zero appends; oversized positions are clamped to the end.
                    $position = $requested > 0 ? min($requested, $lastPosition) : $lastPosition;

                    if ($oldActive && $oldSlug === $newSlug) {
                        $oldPosition = (int) $stored->view_order;
                        if ($position < $oldPosition) {
                            $siblings->whereBetween('view_order', [$position, $oldPosition - 1])
                                ->increment('view_order', 1, ['updated_at' => now()]);
                        } elseif ($position > $oldPosition) {
                            $siblings->whereBetween('view_order', [$oldPosition + 1, $position])
                                ->decrement('view_order', 1, ['updated_at' => now()]);
                        }
                    } else {
                        $siblings->where('view_order', '>=', $position)
                            ->increment('view_order', 1, ['updated_at' => now()]);
                    }
                    $model->setAttribute('view_order', $position);
                } else {
                    $model->setAttribute('view_order', $requested);
                }

                if ($persist() === false) {
                    // Cancelled model events must also undo the sibling shifts.
                    throw new ContentOrderingCancelled;
                }

                return true;
            });
        } catch (ContentOrderingCancelled) {
            return false;
        }
    }

    public function delete(Model $model, Closure $persist): ?bool
    {
        if (! $model->exists) {
            return $persist();
        }

        try {
            return $this->transaction($model, function () use ($model, $persist): ?bool {
                $this->lock($model);
                $stored = $this->stored($model);
                $active = ! $model instanceof Faq || $stored->deleted_at === null;
                $result = $persist();
                if ($result === false) {
                    throw new ContentOrderingCancelled;
                }

                if ($active && $result) {
                    $this->siblings($model, $stored->render_page_slug)
                        ->where('view_order', '>', $stored->view_order)
                        ->decrement('view_order', 1, ['updated_at' => now()]);
                }

                return $result;
            });
        } catch (ContentOrderingCancelled) {
            return false;
        }
    }

    private function transaction(Model $model, Closure $action): mixed
    {
        $attributes = $model->getAttributes();
        $original = $model->getRawOriginal();
        $exists = $model->exists;
        $recentlyCreated = $model->wasRecentlyCreated;
        $reset = function () use ($model, $attributes, $original, $exists, $recentlyCreated): void {
            $model->exists = $exists;
            $model->wasRecentlyCreated = $recentlyCreated;
            $model->setRawAttributes($original, true);
            $model->syncChanges();
            $model->setRawAttributes($attributes);
        };
        $attempt = 0;

        try {
            return $model->getConnection()->transaction(function () use ($action, $reset, &$attempt) {
                if ($attempt++ > 0) {
                    $reset();
                }

                return $action();
            }, 5);
        } catch (Throwable $exception) {
            $reset();
            throw $exception;
        }
    }

    private function lock(Model $model): void
    {
        // A stable mutex also protects empty page groups. Separate rows let blog
        // and FAQ ordering operate independently; all writes use this transaction.
        $model->getConnection()->table('content_order_locks')
            ->where('content_type', $model->getTable())
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function stored(Model $model): object
    {
        $stored = $model->getConnection()->table($model->getTable())
            ->where($model->getKeyName(), $model->getKey())
            ->lockForUpdate()->first();

        if (! $stored) {
            throw (new ModelNotFoundException)->setModel($model::class, [$model->getKey()]);
        }

        return $stored;
    }

    private function siblings(Model $model, ?string $slug): Builder
    {
        $query = $model->getConnection()->table($model->getTable())
            ->where('render_page_slug', $slug);
        if ($model->exists) {
            $query->where($model->getKeyName(), '!=', $model->getKey());
        }
        if ($model instanceof Faq) {
            $query->whereNull('deleted_at');
        }

        return $query;
    }
}
