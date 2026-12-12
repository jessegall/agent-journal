<?php

declare (strict_types=1);
namespace Tests\Fixtures\RefactorTools\RecordData\Data;

use App\Http\Data\RecordReaderData;
use Tests\Fixtures\RefactorTools\RecordData\Models\Shelf;
/**
 * A shelf as the reader beside its list shows it, built from the model.
 */
final class ShelfReaderData extends RecordReaderData
{
    private const string READER_BOOKS = 'Books';
    /**
     * The shelf with its books and its actions.
     */
    public static function fromShelf(Shelf $shelf): RecordReaderData
    {
        $resource = $shelf->name;
        $reader = self::titled($resource)->withMeta(Shelf::LABEL . " {$shelf->number}")->withField(self::READER_BOOKS, $shelf->bookCount());
        return array_reduce($shelf->actions, static fn(RecordReaderData $reader, string $action): RecordReaderData => self::withAction($shelf, $reader, $action), $reader);
    }
    /**
     * The reader with one more action.
     */
    private static function withAction(Shelf $shelf, RecordReaderData $reader, string $action): RecordReaderData
    {
        return $reader->withField(Shelf::LABEL, $action);
    }
}
