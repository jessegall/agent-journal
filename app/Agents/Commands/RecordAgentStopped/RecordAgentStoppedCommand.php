<?php

declare(strict_types=1);

namespace App\Agents\Commands\RecordAgentStopped;

use App\Agents\Enums\AccessType;
use App\Agents\Policies\AgentPolicy;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;
use App\Bus\Contracts\AgentStackCommand;
use App\States\Data\StackTarget;

/**
 * A session's turn state records that its agent stopped after this turn with no work left, with the words it closed
 * the turn with: the stop is recorded once, a subagent's closing words go into the inbox it shares with its parent,
 * and the parent is told.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
#[Authorize(AgentPolicy::class, AccessType::Edit)]
final readonly class RecordAgentStoppedCommand extends Command implements AgentStackCommand
{
    public function __construct(public StackTarget $stack, public string $turnId, public string $closingWords) {}

    public function target(): StackTarget
    {
        return $this->stack;
    }
}
