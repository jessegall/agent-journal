<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;
use App\Http\Pages\Contracts\ReadableRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * Reads the reader of any record by its reference, for a page that shows a record of a domain it does not know.
 */
final readonly class ReadableRecordReader implements Contracts\ReadableRecordReader
{
    public function __construct(private RecordTypeRegistry $records) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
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
