<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\WaitingState;
use App\States\Contracts\Work\FinishingState;
use App\States\AgentState;
use App\Agents\Data\AgentText;
use PhpOption\Option;
use PhpOption\Some;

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

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        $this->instructionRequests++;

        return new Some(AgentText::of('core.skills.read_now', ['skills' => $this->words]));
    }
}
