<?php

declare(strict_types=1);

namespace App\Agents\Inputs;

use App\Agents\Contracts\HookInput;
use App\Agents\Contracts\RunningToolTracker;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Drivers\Inputs\Dtos\PromptDetails;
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

final readonly class PromptSubmitted implements HookInput
{
    public function __construct(
        public HookIdentity $hook,
        public PromptDetails $prompt,
    ) {}

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    public function methodName(): string
    {
        return 'onPromptSubmitted';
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
        return $state->onPromptSubmitted($this);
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
        $tools->cleared($target);
    }
}
