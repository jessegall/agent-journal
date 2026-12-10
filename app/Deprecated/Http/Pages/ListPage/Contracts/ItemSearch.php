<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Contracts;

/**
 * Says whether a row held in memory matches the words searched for, for a list page whose query is an item query; a
 * page names its search by class.
 *
 * @template TItem
 *
 * @deprecated
 */
interface ItemSearch
{
    /**
     * @param  TItem  $item
     */
    public function matches(mixed $item, string $words): bool;
}
