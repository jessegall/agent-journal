<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a script.
 */
interface ScriptEvent extends BusMessage
{
    /**
     * The id of the script the event is about.
     */
    public string $scriptId { get; }
}
