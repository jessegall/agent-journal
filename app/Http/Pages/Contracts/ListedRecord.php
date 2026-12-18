<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\ListPageItemData;

/**
 * A record that shows as an item of its list page; its #[ReloadSignal] names the event groups after which the list is
 * read again.
 */
interface ListedRecord
{
    /**
     * The record as an item of its list.
     */
    public function toListItem(): ListPageItemData;
}
