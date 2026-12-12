<?php

declare(strict_types=1);

namespace App\Engine\Setups\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to an actor's run through a setup.
 */
interface SetupRunEvent extends BusMessage
{
    /**
     * The setup run that changed.
     */
    public string $setupRunId { get; }
}
