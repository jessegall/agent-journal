<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordData;

use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;

/**
 * A shelf that builds its own reader and hands its list item to its Data class.
 */
final class Shelf
{
    public string $name = 'Top shelf';

    /**
     * The shelf with its name.
     */
    public function toRecordReader(): RecordReaderData
    {
        return RecordReaderData::titled($this->name);
    }

    /**
     * The shelf as an item of its list.
     */
    public function toListItem(): ListPageItemData
    {
        return ShelfListItemData::from($this);
    }
}
