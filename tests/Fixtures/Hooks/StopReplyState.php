<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use App\Agents\Inputs\StopRequested;
use Generator;

/**
 * A test state that answers a stop with what it was given: nothing, a decision, a line, or several to yield.
 */
final class StopReplyState extends AgentState
{
    /**
     * @param  ReplyPiece|Command<mixed>|Event|Generator<int, ReplyPiece|Command<mixed>|Event>  $reply
     */
    public function __construct(private readonly ReplyPiece|Command|Event|AgentState|Generator $reply) {}

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>
     */
    public function onStopRequested(StopRequested $input): ReplyPiece|Command|Event|AgentState|Generator
    {
        return $this->reply;
    }

}
