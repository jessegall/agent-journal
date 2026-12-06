<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\AgentCommand;
use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Contracts\AgentStackCommand;
use App\States\Data\StackTarget;

/**
 * A session's turn state records that its agent stopped after this turn with no work left: the stop is recorded once,
 * and the agent's parent is told. Notifying the parent reads its default inbox and the members who receive the notice.
 *
 * @extends AgentCommand<null>
 */
#[ReadsOneSnapshot]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RecordAgentStoppedCommand extends AgentCommand implements AgentStackCommand
{
    public function __construct(public StackTarget $stack, public string $turnId) {}

    public function target(): StackTarget
    {
        return $this->stack;
    }
}
