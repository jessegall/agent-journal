<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\AgentState;
use App\Agents\Dtos\AgentText;

/**
 * A test state that waits on its agent or not, as it was made, and counts how often it was asked for its
 * instruction.
 */
final class FollowInstructionState extends AgentState implements FinishingState, WaitingState, InstructingState
{
    public int $instructionRequests = 0;

    public function __construct(private readonly bool $isWaiting, private readonly string $words) {}

    public function isFinished(): bool
    {
        return false;
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->isWaiting;
    }

    public function instruction(): AgentText
    {
        $this->instructionRequests++;

        return AgentText::of('core.skills.read_now', ['skills' => $this->words]);
    }
}
