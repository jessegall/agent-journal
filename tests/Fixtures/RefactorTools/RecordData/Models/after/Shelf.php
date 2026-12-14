<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RecordData\Models;

use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use Tests\Fixtures\RefactorTools\RecordData\Data\ShelfListItemData;
use Tests\Fixtures\RefactorTools\RecordData\Data\ShelfReaderData;

/**
 * A shelf that builds its own reader and list item.
 */
final class Shelf implements ListedRecord, ReadableRecord
{
    public const string LABEL = 'Shelf';

    public string $id = 'shelf-1';

    public string $name = 'Top shelf';

    public int $number = 3;

    /**
     * @var list<string>
     */
    public array $actions = ['Dust', 'Sort'];

    /**
     * A shelf never changes.
     */
    public static function invalidatedBy(): array
    {
        return [];
    }

    /**
     * The shelf with its books and its actions.
     */
    public function toRecordReader(): RecordReaderData
    {
        return ShelfReaderData::from($this);
    }

    /**
     * The shelf as an item of its list.
     */
    public function toListItem(): ListPageItemData
    {
        return ShelfListItemData::from($this);
    }

    /**
     * How many books the shelf holds, as text.
     */
    public function bookCount(): string
    {
        return '12';
    }
}
