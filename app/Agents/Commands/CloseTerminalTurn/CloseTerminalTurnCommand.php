<?php

declare(strict_types=1);

namespace App\Agents\Commands\CloseTerminalTurn;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Concerns\TargetsSessionStack;
use App\Bus\Contracts\AgentStackCommand;

/**
 * A terminal session's turn state closes the running turn at a stop every state let through: only that state runs it.
 *
 * @extends AgentCommand<null>
 */
#[HandledBy(CloseTerminalTurnHandler::class)]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class CloseTerminalTurnCommand extends AgentCommand implements AgentStackCommand
{
    use TargetsSessionStack;

    public function __construct(
        public string $agentId,
        public string $sessionId,
        public string $turnId,
    ) {}
}
