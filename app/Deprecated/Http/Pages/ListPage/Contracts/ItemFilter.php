<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Contracts;

use App\Deprecated\Http\ListPage\ItemQuery;
use App\Deprecated\Http\Pages\ListPage\Contracts\Filter;

/**
 * One filter of a list page whose query is an item query, of rows held in memory, a case of the enum the page names.
 * The case a page shows when none is chosen has the value ''.
 *
 * @template TItem
 *
 * @extends Filter<ItemQuery<TItem>>
 *
 * @deprecated
 */
interface ItemFilter extends Filter
{
    /**
     * The filter's name as the list shows it.
     */
    public function label(): string;
}
