<?php

declare(strict_types=1);

namespace App\Sessions\Commands\QueueTurnDispatch;

use App\Bus\Attributes\HandledBy;
use App\Sessions\Data\TurnRequest;
use App\Sessions\SessionCommand;

/**
 * Asks the dispatcher to start a turn for the request. Only queueing a turn and asking an actor for its attention run
 * it.
 *
 * @extends SessionCommand<null>
 */
#[HandledBy(QueueTurnDispatchHandler::class)]
final readonly class QueueTurnDispatchCommand extends SessionCommand
{
    public function __construct(public TurnRequest $request) {}
}
