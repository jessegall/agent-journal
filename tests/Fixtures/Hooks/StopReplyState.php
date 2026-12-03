<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use App\States\AgentState;
use App\States\Decisions\Contracts\ReplyPart;
use App\Agents\Inputs\StopRequested;
use Generator;

/**
 * A test state that answers a stop with what it was given: nothing, a decision, a line, or several to yield.
 */
final class StopReplyState extends AgentState
{
    /**
     * @param  ReplyPart|Command<mixed>|Event|Generator<int, ReplyPart|Command<mixed>|Event>  $reply
     */
    public function __construct(private readonly ReplyPart|Command|Event|AgentState|Generator $reply) {}

    /**
     * @return ReplyPart|Command<mixed>|Event|AgentState|Generator<int, ReplyPart|Command<mixed>|Event|AgentState>
     */
    public function onStopRequested(StopRequested $input): ReplyPart|Command|Event|AgentState|Generator
    {
        return $this->reply;
    }

}
