<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Bus\Contracts\Command;
use App\Contracts\Events\Event;
use App\States\AgentState;
use App\States\Decisions\Contracts\AnswerPart;
use App\Support\Inputs\StopRequested;
use Generator;

/**
 * A test state that answers a stop with what it was given: nothing, a decision, a line, or several to yield.
 */
final class StopAnswerState extends AgentState
{
    /**
     * @param  AnswerPart|Command<mixed>|Event|Generator<int, AnswerPart|Command<mixed>|Event>  $answer
     */
    public function __construct(private readonly AnswerPart|Command|Event|AgentState|Generator $answer) {}

    /**
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>
     */
    public function onStopRequested(StopRequested $input): AnswerPart|Command|Event|AgentState|Generator
    {
        return $this->answer;
    }

    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}
