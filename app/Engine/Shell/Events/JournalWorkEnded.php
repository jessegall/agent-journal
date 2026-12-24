<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * Work the journal does itself ended, was cancelled or failed; a domain that does such work sends one with each end.
 */
interface JournalWorkEnded extends BusMessage
{
    /**
     * The record the work was done on.
     */
    public function endedWork(): RecordReference;
}
