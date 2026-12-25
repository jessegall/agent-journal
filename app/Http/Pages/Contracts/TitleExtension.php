<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Http\Data\ReaderTitleExtensionData;

/**
 * What one domain adds to the line under the title of a record, in its reader and on the page its text is written on.
 */
interface TitleExtension
{
    /**
     * What stands under the title of the record; none for a record this domain adds nothing to.
     *
     * @param  RecordReference  $record
     * @return Option<ReaderTitleExtensionData>
     */
    public function extensionFor(RecordReference $record): Option;

    /**
     * The event groups that change what stands there; none when this domain adds nothing.
     *
     * @param  RecordReference  $record
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(RecordReference $record): array;
}
