<?php

declare(strict_types=1);

namespace App\Agents\Inputs;

use App\Agents\Contracts\HookInput;
use App\Agents\Dtos\RunningToolChange;
use App\Agents\Dtos\ToolLine;
use App\Bus\Contracts\Command;
use App\Drivers\Hooks\Enums\ReplyType;
use App\Processes\Dtos\ShellCommand;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Decisions\Contracts\ReplyPiece;
use App\States\Decisions\StateReplyDecision;
use App\States\Inputs\Contracts\HookHandler;
use App\Support\Inputs\Data\HookIdentity;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @deprecated
 */
final readonly class ShellCommandRequested implements HookInput
{
    /**
     * @param  string  $workFolder  the folder the driver runs the line in, as its hook names it
     */
    public function __construct(
        public HookIdentity $hook,
        public ShellCommand $command,
        public string $workFolder,
    ) {}

    /**
     * The same hook call asking about a replacement command, in the same folder.
     */
    public function replacedBy(ShellCommand $command): self
    {
        return new self($this->hook, $command, $this->workFolder);
    }

    public function identity(): HookIdentity
    {
        return $this->hook;
    }

    /**
     * Whether the whole command line only reads, which no state ever denies.
     */
    public function isReadOnly(): bool
    {
        return $this->command->readsOnly();
    }

    public function methodName(): string
    {
        return 'onShellCommandRequested';
    }

    public function accepts(ReplyType $type): bool
    {
        return $type->fitsAShellCommand();
    }

    /**
     * @return ReplyPiece|Command<mixed>|Event|AgentState|Generator<int, ReplyPiece|Command<mixed>|Event|AgentState>|null
     */
    public function replyBy(HookHandler $state): ReplyPiece|Command|Event|AgentState|Generator|null
    {
        return $state->onShellCommandRequested($this);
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
        if ($decision->replyType() === ReplyType::Deny) {
            return None::create();
        }

        $line = $this->line($decision);

        return new Some(RunningToolChange::start($line));
    }

    private function line(StateReplyDecision $decision): ToolLine
    {
        if ($decision->replyType() === ReplyType::Rewrite) {
            return ToolLine::rewritten($decision->replacementLine());
        }

        return ToolLine::shell($this->command->source);
    }
}
