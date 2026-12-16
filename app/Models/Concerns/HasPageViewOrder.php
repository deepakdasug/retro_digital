<?php

namespace App\Models\Concerns;

use App\Services\ContentOrderingService;

trait HasPageViewOrder
{
    public function save(array $options = [])
    {
        return app(ContentOrderingService::class)->save($this, fn () => parent::save($options));
    }

    public function delete()
    {
        return app(ContentOrderingService::class)->delete($this, fn () => parent::delete());
    }
}
