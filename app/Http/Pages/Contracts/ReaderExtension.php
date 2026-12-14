<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Records\RecordReference;
use App\Http\Data\RecordReaderData;

/**
 * What one domain adds to the reader of any record, such as the comments on it.
 */
interface ReaderExtension
{
    /**
     * The record's reader with this domain's part added.
     */
    public function addTo(RecordReaderData $reader, RecordReference $record): RecordReaderData;
}
