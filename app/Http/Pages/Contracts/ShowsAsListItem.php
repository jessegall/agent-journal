<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\ListPageItemData;

/**
 * A record that shows as an item of its list page.
 */
interface ShowsAsListItem
{
    /**
     * The record as an item of its list.
     */
    public function toListItem(): ListPageItemData;
}
