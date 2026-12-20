<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;

/**
 * What one domain adds to the reader of any record, such as a list below its text.
 */
interface ReaderExtension
{
    /**
     * The record's reader with this domain's part added.
     */
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData;

    /**
     * The event groups that change what this domain adds to the record's reader; none when it adds nothing to the record.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array;
}
