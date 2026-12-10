<?php

declare(strict_types=1);

namespace App\Agents\Inputs;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\RunningToolChange;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Contracts\ReplyPiece;
use App\States\Decisions\StateReplyDecision;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Inputs\Data\HookIdentity;
use App\Support\Inputs\Data\ToolResult;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @deprecated
 */
final readonly class ToolFinished implements HookInput
{
    public function __construct(
        public HookIdentity $hook,
        public ToolResult $finishedTool,
    ) {}

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    public function methodName(): string
    {
        return 'onToolFinished';
    }

    public function accepts(ReplyType $type): bool
    {
        return $type->fitsEveryHook();
    }

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|null
     */
    public function replyBy(HookHandler $state): ReplyPiece|Command|Event|AgentState|Generator|null
    {
        return $state->onToolFinished($this);
    }

    public function leavesAgentIdle(ReplyType $type): bool
    {
        return false;
    }

    public function contextStart(): Option
    {
        return None::create();
    }

    public function finishedTool(): Option
    {
        return Option::fromValue($this->finishedTool);
    }

    /**
     * @return Option<RunningToolChange>
     */
    public function runningToolChange(StateReplyDecision $decision): Option
    {
        return new Some(RunningToolChange::finish());
    }
}
