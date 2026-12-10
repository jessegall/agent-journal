<?php

declare(strict_types=1);

namespace App\Sessions\Commands\WaitTurnDispatchUntil;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * Lets go of one turn dispatch and makes it due after the delay, at once by default. Only admitting, settling and
 * releasing turn dispatch claims run it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(WaitTurnDispatchUntilHandler::class)]
final readonly class WaitTurnDispatchUntilCommand extends SessionCommand
{
    public function __construct(public string $turnDispatchId, public int $delaySeconds = 0) {}
}
