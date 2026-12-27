<?php

declare(strict_types=1);

namespace App\Engine\Records\Events;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Records\RecordReference;

/**
 * A record is gone, so what shows it elsewhere can go too.
 */
interface RecordDeletedEvent extends BusMessage
{
    /**
     * The record as others named it.
     */
    public function deletedRecord(): RecordReference;
}
