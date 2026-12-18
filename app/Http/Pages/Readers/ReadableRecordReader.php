<?php

declare(strict_types=1);

namespace App\Http\Pages\Readers;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Records\RecordTypeRegistry;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use Illuminate\Database\Eloquent\Model;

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
        return $this->records->findRecord($record)
            ->flatMap(self::readableOf(...))
            ->map(static fn (ReadableRecord $readable): RecordReaderData => $readable->toRecordReader());
    }

    /**
     * The record as one that shows a reader; none for any other.
     *
     * @param  Model  $record
     * @return Option<ReadableRecord>
     */
    private static function readableOf(Model $record): Option
    {
        if ($record instanceof ReadableRecord) {
            return new Some($record);
        }

        return None::create();
    }
}
