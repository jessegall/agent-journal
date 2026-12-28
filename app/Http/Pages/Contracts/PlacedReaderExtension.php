<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Records\RecordReference;

/**
 * A part of a record's reader that shows something of other records, such as who has a task: it is read again for what
 * happens to those alone.
 */
interface PlacedReaderExtension extends ReaderExtension
{
    /**
     * The broadcasts that change what this domain adds to the record's reader, each of one other record.
     *
     * @param  RecordReference  $record
     * @return list<string>
     */
    public function reloadEvents(RecordReference $record): array;
}
