<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\FileEditRequested;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Agents\Inputs\ToolFinished;
use App\Agents\Inputs\ToolRequested;
use App\Deprecated\Mcp\Tools\ShellCommandClassifyTool;
use App\Deprecated\Processes\Events\UnknownShellCommandAdmitted;
use App\Deprecated\Shell\Events\ShellCommandClassified;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\ClassifyStart;
use App\Deprecated\States\StartPayloads\ReaderStart;
use Generator;
use App\Deprecated\States\AgentState;
use App\Deprecated\States\CreateReaderState;

/**
 * Holds the agent to classify the programs no rule knows that it ran: from the run it may use a few more tools, then it
 * must put each into a group with shell_commands_classify before anything else; each classification hands the program
 * on to the reader reminder, and the state finishes once none is left.
 *
 * @deprecated
 */
#[StateType('core.processes.classify', schemaVersion: 1)]
final class ClassifyShellCommandState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueState, WaitingState
{
    /**
     * The tools the agent may still use after running a program it must classify.
     */
    private const int TOOL_BUDGET = 5;

    private readonly string $agentId;

    /**
     * @var list<string>
     */
    private array $programs = [];

    private int $toolsLeft = self::TOOL_BUDGET;

    /**
     * Whether the agent was told of the programs it must classify yet.
     */
    private bool $isAnnounced = false;

    public function __construct(ClassifyStart $start)
    {
        $this->agentId = $start->agentId;
        $this->programs = $start->programs;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->agentId, 0);
    }

    public function isFinished(): bool
    {
        return $this->programs === [];
    }

    public function isWaitingOnAgent(): bool
    {
        return $this->programs !== [];
    }

    public function instruction(): AgentText
    {
        if ($this->mustActNow()) {
            return $this->actNowText();
        }

        return $this->classifyText();
    }

    public function listensTo(Event $event): bool
    {
        $agent = ActorReference::forAgent($this->agentId);

        return match (true) {
            $event instanceof UnknownShellCommandAdmitted => $event->owner->isSameAs($agent),
            $event instanceof ShellCommandClassified => $event->classifiedBy->isSameAs($agent),
            default => true,
        };
    }

    public function behaviours(): array
    {
        return [new PreventsToolUse(fn (): int => $this->toolsLeft, $this->actNowText(...), $this->passesTool(...))];
    }

    // ----------[ Hooks ]----------

    /**
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onToolFinished(ToolFinished $input): Generator
    {
        $this->toolsLeft = max(0, $this->toolsLeft - 1);

        if ($this->needsAnnouncing()) {
            $this->isAnnounced = true;

            yield new ContextLine($this->classifyText());
        }

        yield StateReplyDecision::delegate();
    }

    /**
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        if ($this->needsAnnouncing()) {
            $this->isAnnounced = true;

            yield new ContextLine($this->classifyText());
        }

        yield StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The agent ran more programs no rule knows: they wait beside the others, and the budget starts again.
     */
    public function onUnknownShellCommandAdmitted(UnknownShellCommandAdmitted $event): void
    {
        $added = array_diff($event->programs, $this->programs);

        if ($this->hasAddedFindings($added)) {
            $this->programs = [
                ...$this->programs,
                ...$added,
            ];

            $this->toolsLeft = self::TOOL_BUDGET;
            $this->isAnnounced = false;
        }
    }

    /**
     * The agent classified a program: it no longer waits, and it may now write the program's reader.
     */
    public function onShellCommandClassified(ShellCommandClassified $event): CreateReaderState
    {
        $remaining = array_diff($this->programs, [$event->program]);
        $this->programs = array_values($remaining);

        return new CreateReaderState(new ReaderStart($this->agentId, [$event->program]));
    }

    // ----------[ Internals ]----------

    private function needsAnnouncing(): bool
    {
        return $this->isWaitingOnAgent() && ! $this->isAnnounced;
    }

    private function passesTool(FileEditRequested|ShellCommandRequested|ToolRequested $input): bool
    {
        return PreventsToolUse::isReadOnly($input)
            || ($input instanceof ToolRequested && $input->operation->name === ShellCommandClassifyTool::NAME);
    }

    private function mustActNow(): bool
    {
        return $this->isWaitingOnAgent() && $this->toolsLeft === 0;
    }

    private function classifyText(): AgentText
    {
        return AgentText::of('core.processes.classify', [
            'programs' => $this->programList(),
            'left' => $this->toolsLeft,
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.processes.classify_now', ['programs' => $this->programList()]);
    }

    private function programList(): string
    {
        return implode(', ', $this->programs);
    }

    /** @phpstan-assert-if-true !array{} $added */
    private function hasAddedFindings(mixed $added): bool
    {
        return $added !== [];
    }
}
