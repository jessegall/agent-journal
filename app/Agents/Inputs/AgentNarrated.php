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
use Generator;
use PhpOption\None;
use PhpOption\Option;

/**
 * The agent wrote a piece of mid-turn text.
 *
 * @deprecated
 */
final readonly class AgentNarrated implements HookInput
{
    public function __construct(
        public HookIdentity $hook,
        public string $text,
    ) {}

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    public function methodName(): string
    {
        return 'onAgentNarrated';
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
        return $state->onAgentNarrated($this);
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
        return None::create();
    }

    /**
     * @return Option<RunningToolChange>
     */
    public function runningToolChange(StateReplyDecision $decision): Option
    {
        return None::create();
    }
}
