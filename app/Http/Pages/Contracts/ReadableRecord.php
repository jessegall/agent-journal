<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Engine\Domains\Contracts\LiveRecord;
use App\Http\Data\RecordReaderData;

/**
 * A record that shows in the library's record reader beside its list.
 */
interface ReadableRecord extends LiveRecord
{
    /**
     * The record as the reader shows it.
     */
    public function toRecordReader(): RecordReaderData;
}
