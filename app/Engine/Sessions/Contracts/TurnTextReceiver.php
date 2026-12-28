<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Dto\TurnTextPiece;
use Carbon\CarbonImmutable;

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
     *
     * @param  RunOrigin  $origin
     * @param  Option<CarbonImmutable>  $openSince  when the first text began that stands in no message yet, which stays with
     *                                              those after it; none to let go of all
     */
    public function forget(RunOrigin $origin, Option $openSince = new None()): void;

    /**
     * Takes back what the agent wrote in the run and still shows, as no message will hold it.
     */
    public function withdraw(RunOrigin $origin): void;
}
