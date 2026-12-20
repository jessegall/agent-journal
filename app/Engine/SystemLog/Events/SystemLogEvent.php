<?php

declare(strict_types=1);

namespace App\Engine\SystemLog\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to an entry of the system log.
 */
interface SystemLogEvent extends BusMessage
{
    /**
     * The entry.
     */
    public string $entryId { get; }
}
