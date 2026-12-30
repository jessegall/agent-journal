<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\States\HeldLine;
use App\Engine\States\WakeLine;

/**
 * Keeps the lines that states give their agents until those can read them.
 */
interface AgentLineKeeper
{
    /**
     * The message that keeps the line for the agent's next step.
     */
    public function commandToHold(string $actorId, HeldLine $line): BusMessage;

    /**
     * The message that keeps the line, and starts the agent when it does nothing.
     */
    public function commandToWake(string $actorId, WakeLine $line): BusMessage;
}
