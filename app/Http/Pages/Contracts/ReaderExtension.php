<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderAdditionData;
use App\Http\Enums\ReaderPart;

/**
 * What one domain adds to the page of any record, such as a list below its text.
 */
interface ReaderExtension
{
    /**
     * The part of the page this adds to, which is read again without the others.
     */
    public function part(): ReaderPart;

    /**
     * The part with what this domain adds for the record.
     */
    public function addTo(ReaderAdditionData $added, RecordReference $record): ReaderAdditionData;

    /**
     * The event groups that change what this domain adds for the record; none when it adds nothing.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array;
}
