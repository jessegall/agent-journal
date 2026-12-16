<?php

declare(strict_types=1);

namespace App\Http\Pages\Readers;

use App\Engine\Domains\RootModel;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the reader of any record by its reference, for a page that shows a record of a domain it does not know.
 */
final readonly class ReadableRecordReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * The reader of the record the reference points to; none for a record that is gone or shows no reader.
     *
     * @param  RecordReference  $record
     * @return Option<RecordReaderData>
     */
    public function readerOf(RecordReference $record): Option
    {
        return $this->records->findClassOf($record->type)
            ->flatMap(static fn (string $class): Option => $class::query()->whereKey($record->id)->option())
            ->flatMap(self::readableOf(...))
            ->map(static fn (ReadableRecord $readable): RecordReaderData => $readable->toRecordReader());
    }

    /**
     * The record as one that shows a reader; none for any other.
     *
     * @param  RootModel  $record
     * @return Option<ReadableRecord>
     */
    private static function readableOf(RootModel $record): Option
    {
        if ($record instanceof ReadableRecord) {
            return new Some($record);
        }

        return None::create();
    }
}
