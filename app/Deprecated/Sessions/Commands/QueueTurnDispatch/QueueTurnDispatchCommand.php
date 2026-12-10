<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\QueueTurnDispatch;

use App\Deprecated\Sessions\Data\TurnRequest;
use App\Deprecated\Sessions\SessionCommand;

/**
 * Asks the dispatcher to start a turn for the request. Only queueing a turn and asking an actor for its attention run
 * it.
 *
 * @extends SessionCommand<null>
 *
 * @deprecated
 */
final readonly class QueueTurnDispatchCommand extends SessionCommand
{
    public function __construct(public TurnRequest $request) {}
}
