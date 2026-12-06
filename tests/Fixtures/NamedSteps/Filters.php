<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamedSteps;

use Illuminate\Support\Collection;

function filters(array $items, Collection $collection): void {
    array_filter($items, fn ($item) => ! $item->isActive());
    $collection->filter(function ($item) { return ! $item->isActive(); });
    $collection->reject(fn ($item) => $item->isActive());
    $collection->filter(fn ($item) => $item->isActive() && ! $item->isRetired());
}
