<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RecordData\Data;

use App\Http\Data\ListPageItemData;
use Tests\Fixtures\RefactorTools\RecordData\Models\Shelf;
use App\Http\Enums\Icon;

/**
 * A shelf as an item of its list.
 */
final class ShelfListItemData extends ListPageItemData
{
    /**
     * The shelf as an item of its list.
     */
    public static function fromShelf(Shelf $shelf): ListPageItemData
    {
        $href = '/shelves';
        return self::of($shelf->id, $shelf->name, Icon::Book, $href)->withLine($shelf->bookCount());
    }
}
