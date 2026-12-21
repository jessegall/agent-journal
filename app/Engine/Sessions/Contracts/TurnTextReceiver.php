<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;

/**
 * Receives what an agent thinks and answers while it writes it.
 */
interface TurnTextReceiver
{
    /**
     * Receives the next words the agent wrote in the run.
     */
    public function receive(RunOrigin $origin, TurnTextPiece $piece): void;

    /**
     * Lets go of what the agent wrote in the run, as it stands in a message now.
     */
    public function forget(RunOrigin $origin): void;
}
