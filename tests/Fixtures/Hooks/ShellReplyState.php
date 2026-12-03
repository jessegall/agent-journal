<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks;

use App\Bus\Contracts\Command;
use App\States\Contracts\Events\Event;
use App\States\AgentState;
use App\States\Decisions\Contracts\ReplyPart;
use App\Agents\Inputs\ShellCommandRequested;
use Closure;
use Generator;

/**
 * A test state that answers each shell line with what its closure gives for it.
 */
final class ShellReplyState extends AgentState
{
    /**
     * @param  Closure(ShellCommandRequested): (ReplyPart|Command<mixed>|Event|Generator<int, ReplyPart|Command<mixed>|Event>)  $reply
     */
    public function __construct(private readonly Closure $reply) {}

    /**
     * @return ReplyPart|Command<mixed>|Event|Generator<int, ReplyPart|Command<mixed>|Event>
     */
    public function onShellCommandRequested(ShellCommandRequested $input): ReplyPart|Command|Event|Generator
    {
        return ($this->reply)($input);
    }

}
