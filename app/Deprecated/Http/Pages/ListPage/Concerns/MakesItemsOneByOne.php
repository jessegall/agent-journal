<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Concerns;

use Illuminate\Support\Collection;

/**
 * For a list page whose rows need nothing read together: each item becomes its row through the page's own rowOf().
 *
 * @deprecated
 */
trait MakesItemsOneByOne
{
    protected function itemsOf(Collection $items): array
    {
        return array_values($items->map($this->itemOf(...))->all());
    }
}
