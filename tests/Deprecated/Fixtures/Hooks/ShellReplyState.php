<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\Decisions\Contracts\ReplyPiece;
use App\Agents\Inputs\ShellCommandRequested;
use Closure;
use Generator;

/**
 * A test state that answers each shell line with what its closure gives for it.
 */
final class ShellReplyState extends AgentState
{
    /**
     * @param  Closure(ShellCommandRequested): (ReplyPiece|Command<mixed>|Event|Generator<int, ReplyPiece|Command<mixed>|Event>)  $reply
     */
    public function __construct(private readonly Closure $reply) {}

    /**
     * @return ReplyPiece|Command<mixed>|Event|Generator<int, ReplyPiece|Command<mixed>|Event>
     */
    public function onShellCommandRequested(ShellCommandRequested $input): ReplyPiece|Command|Event|Generator
    {
        return ($this->reply)($input);
    }

}
