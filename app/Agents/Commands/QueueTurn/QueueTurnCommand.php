<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\AgentCommand;
use App\Sessions\Data\TurnRequest;

/**
 * A session's turn state queues the turn it claimed, to run once the change that claimed it commits.
 *
 * @extends AgentCommand<null>
 *
 * @deprecated
 */
final readonly class QueueTurnCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
