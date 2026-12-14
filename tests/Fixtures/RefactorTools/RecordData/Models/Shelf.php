<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\RecordData\Models;

use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Enums\Icon;
use Tests\Fixtures\RefactorTools\RecordData\Data\ShelfListItemData;

/**
 * A shelf that builds its own reader and list item.
 */
final class Shelf implements ListedRecord, ReadableRecord
{
    public const string LABEL = 'Shelf';

    private const string READER_BOOKS = 'Books';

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
        $shelf = $this->name;

        $reader = RecordReaderData::titled($shelf)
            ->withMeta(self::LABEL." {$this->number}")
            ->withField(self::READER_BOOKS, $this->bookCount());

        return array_reduce($this->actions, $this->withAction(...), $reader);
    }

    /**
     * The shelf as an item of its list.
     */
    public function toListItem(): ListPageItemData
    {
        $href = '/shelves';

        return ShelfListItemData::of($this->id, $this->name, Icon::Book, $href)->withLine($this->bookCount());
    }

    /**
     * How many books the shelf holds, as text.
     */
    private function bookCount(): string
    {
        return '12';
    }

    /**
     * The reader with one more action.
     */
    private function withAction(RecordReaderData $reader, string $action): RecordReaderData
    {
        return $reader->withField(self::LABEL, $action);
    }
}
