<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Sessions\Data\TurnRequest;

/**
 * A session's turn state queues the turn it claimed, to run once the change that claimed it commits.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(QueueTurnHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class QueueTurnCommand extends AgentCommand
{
    public function __construct(public TurnRequest $request) {}
}
