<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

use App\Http\Data\RecordReaderData;

/**
 * A record that shows in the library's record reader beside its list; its #[ReloadSignal] names the event groups after
 * which the reader is read again.
 */
interface ReadableRecord
{
    /**
     * The record as the reader shows it.
     */
    public function toRecordReader(): RecordReaderData;
}
