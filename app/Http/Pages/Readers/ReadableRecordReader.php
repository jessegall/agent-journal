<?php

declare(strict_types=1);

namespace App\Http\Pages\Readers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\VisibleRecordReader;
use App\Http\Pages\Contracts\ReadableRecord;
use Illuminate\Database\Eloquent\Model;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads the reader of any record by its reference, for a page that shows a record of a domain it does not know.
 */
final readonly class ReadableRecordReader
{
    public function __construct(private VisibleRecordReader $records, private CurrentActor $actors) {}

    /**
     * The reader of the record the reference points to; none for a record that is gone or shows no reader.
     *
     * @param  RecordReference  $record
     * @return Option<RecordReaderData>
     */
    public function readerOf(RecordReference $record): Option
    {
        return $this->records->find($record, $this->actors->actor())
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
