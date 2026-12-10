<?php

declare(strict_types=1);

namespace App\Sessions\Commands\FinishTurnDispatch;

use App\Bus\Attributes\HandledBy;
use App\Sessions\SessionCommand;

/**
 * Finishes a turn dispatch: it has nothing more to start. Only admitting and settling a turn dispatch run it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(FinishTurnDispatchHandler::class)]
final readonly class FinishTurnDispatchCommand extends SessionCommand
{
    public function __construct(public string $turnDispatchId) {}
}
