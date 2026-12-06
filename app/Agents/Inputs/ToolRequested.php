<?php

declare(strict_types=1);

namespace App\Agents\Inputs;

use App\Access\Dtos\AccessOperationDeclaration;
use App\Agents\Contracts\HookInput;
use App\Agents\Contracts\RunningToolTracker;
use App\Agents\Dtos\ToolLine;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ReplyType;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\Contracts\ReplyPiece;
use App\States\Decisions\StateReplyDecision;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Inputs\Data\HookIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;

/**
 * A native tool call that is neither a shell command nor a file edit, such as a read, a search, a web fetch or an MCP
 * tool, with the operation its driver adapter declared for it.
 */
final readonly class ToolRequested implements HookInput
{
    public function __construct(
        public HookIdentity $hook,
        public AccessOperationDeclaration $operation,
    ) {}

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    /**
     * Whether the tool only reads, which no state ever denies.
     */
    public function isReadOnly(): bool
    {
        return $this->operation->readsOnly();
    }

    public function methodName(): string
    {
        return 'onToolRequested';
    }

    public function accepts(ReplyType $type): bool
    {
        return $type->fitsWithoutRewrite();
    }

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|null
     */
    public function replyBy(HookHandler $state): ReplyPiece|Command|Event|AgentState|Generator|null
    {
        return $state->onToolRequested($this);
    }

    public function leavesAgentIdle(ReplyType $type): bool
    {
        return false;
    }

    public function contextStart(): Option
    {
        return None::create();
    }

    public function recordTool(RunningToolTracker $tools, StackTarget $target, StateReplyDecision $decision): void
    {
        if ($decision->replyType() === ReplyType::Deny) {
            return;
        }

        $tools->started($target, ToolLine::operation($this->operation));
    }
}
