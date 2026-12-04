<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Contracts;

/**
 * One filter of a list page whose query is an item query, a case of the enum the page names: its label, and whether
 * a row held in memory passes it. The case a page shows when none is chosen has the value ''.
 *
 * @template TItem
 */
interface ItemFilter
{
    /**
     * The filter's name as the list shows it.
     */
    public function label(): string;

    /**
     * @param  TItem  $item
     */
    public function passes(mixed $item): bool;
}
