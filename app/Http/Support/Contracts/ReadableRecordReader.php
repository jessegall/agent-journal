<?php

declare(strict_types=1);

namespace App\Http\Support\Contracts;

use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;

/**
 * Reads the reader of any record by its reference, for a page that shows a record of a domain it does not know.
 */
interface ReadableRecordReader
{
    /**
     * The reader of the record the reference points to; none for a record that is gone or shows no reader.
     *
     * @param  RecordReference  $record
     * @return Option<RecordReaderData>
     */
    public function readerOf(RecordReference $record): Option;
}
