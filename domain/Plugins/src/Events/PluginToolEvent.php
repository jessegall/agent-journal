<?php

declare(strict_types=1);

namespace Domain\Plugins\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something came of a call of a plugin's tool that waited for the copy of its caller.
 */
interface PluginToolEvent extends BusMessage
{
    /**
     * The id of the process that sends the copy.
     */
    public string $processId { get; }

    /**
     * The agent that called the tool.
     */
    public string $callerActorId { get; }
}
