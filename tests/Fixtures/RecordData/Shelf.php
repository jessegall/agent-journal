<?php

declare(strict_types=1);

namespace Tests\Fixtures\RecordData;

use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;

/**
 * A shelf that builds its own reader and hands its list item to its Data class.
 */
final class Shelf implements ListedRecord, ReadableRecord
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

    /**
     * A shelf never changes.
     */
    public static function invalidatedBy(): array
    {
        return [];
    }
}
