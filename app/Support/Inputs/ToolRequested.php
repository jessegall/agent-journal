<?php

declare(strict_types=1);

namespace App\Support\Inputs;

use App\Access\Data\Operation;
use App\Agents\Contracts\RunningTools;
use App\Agents\Data\ToolLine;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\AnswerType;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Decisions\Contracts\AnswerPart;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Decisions\Decision;
use App\Support\Inputs\Contracts\HookInput;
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
        public Operation $operation,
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

    public function accepts(AnswerType $type): bool
    {
        return $type->fitsWithoutRewrite();
    }

    /**
     * @return AnswerPart|Command<mixed>|Event|AgentState|Generator<int, AnswerPart|Command<mixed>|Event|AgentState>
     */
    public function answerBy(HookHandler $state): AnswerPart|Command|Event|AgentState|Generator
    {
        return $state->onToolRequested($this);
    }

    public function leavesAgentIdle(AnswerType $type): bool
    {
        return false;
    }

    public function contextStart(): Option
    {
        return None::create();
    }

    public function recordTool(RunningTools $tools, StackTarget $target, Decision $decision): void
    {
        if ($decision->answerType() === AnswerType::Deny) {
            return;
        }

        $tools->started($target, ToolLine::operation($this->operation));
    }
}
