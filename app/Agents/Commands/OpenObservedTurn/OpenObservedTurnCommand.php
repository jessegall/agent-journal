<?php

declare(strict_types=1);

namespace App\Agents\Commands\OpenObservedTurn;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Contracts\AgentStackCommand;
use App\Sessions\Data\TurnRequest;
use App\States\Data\StackTarget;

/**
 * A terminal session's turn state opens the turn a prompt typed in its terminal started: only that state runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(OpenObservedTurnHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class OpenObservedTurnCommand extends AgentCommand implements AgentStackCommand
{
    public function __construct(public TurnRequest $request) {}

    public function target(): StackTarget
    {
        return new StackTarget($this->request->agentId, $this->request->sessionId);
    }
}
