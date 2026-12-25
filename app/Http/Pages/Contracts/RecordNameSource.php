<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Http\Data\RecordNameData;

/**
 * Names the records of a domain that have no number, such as a chat, where a text names them by their id.
 */
interface RecordNameSource
{
    /**
     * What the record is called in a text, with its address; none for a record of another kind.
     *
     * @param  RootModel  $record
     * @return Option<RecordNameData>
     */
    public function nameOf(RootModel $record): Option;
}
