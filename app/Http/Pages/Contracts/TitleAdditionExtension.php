<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderTitleAdditionData;

/**
 * What one domain adds to the line under the title of a record, in its reader and on the page its text is written on.
 */
interface TitleAdditionExtension
{
    /**
     * The part for the record; none for a record this domain adds nothing to.
     *
     * @param  RecordReference  $record
     * @return Option<ReaderTitleAdditionData>
     */
    public function additionFor(RecordReference $record): Option;

    /**
     * The event groups that change the part of the record; none when it has no part.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array;
}
