<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Contracts;

use App\Http\Pages\ListPage\ItemQuery;

/**
 * One filter of a list page whose query is an item query, of rows held in memory, a case of the enum the page names.
 * The case a page shows when none is chosen has the value ''.
 *
 * @template TItem
 *
 * @extends Filter<ItemQuery<TItem>>
 */
interface ItemFilter extends Filter
{
    /**
     * The filter's name as the list shows it.
     */
    public function label(): string;
}
