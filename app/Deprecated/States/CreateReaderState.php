<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ToolFinished;
use App\Deprecated\Shell\Events\ShellCommandClassified;
use App\Deprecated\Shell\Events\ShellCommandReaderWritten;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\ReaderStart;
use Generator;
use App\Deprecated\States\AgentState;

/**
 * Reminds the agent, every ten tools and never holding it, that programs it classified still have no reader, until it
 * writes one for each with shell_commands_write_reader.
 *
 * @deprecated
 */
#[StateType('core.processes.reader', schemaVersion: 1)]
final class CreateReaderState extends AgentState implements FinishingState, SubjectState, UniqueState
{
    /**
     * The tools between two reminders.
     */
    private const int REMINDER_INTERVAL = 10;

    private readonly string $agentId;

    /**
     * @var list<string>
     */
    private array $programs = [];

    private int $toolsSinceReminder = 0;

    public function __construct(ReaderStart $start)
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

    public function listensTo(Event $event): bool
    {
        $agent = ActorReference::forAgent($this->agentId);

        return match (true) {
            $event instanceof ShellCommandClassified => $event->classifiedBy->isSameAs($agent),
            $event instanceof ShellCommandReaderWritten => $event->writer->isSameAs($agent),
            default => true,
        };
    }

    // ----------[ Hooks ]----------

    /**
     * @return Generator<int, ContextLine|StateReplyDecision>
     */
    public function onToolFinished(ToolFinished $input): Generator
    {
        $this->toolsSinceReminder++;

        if ($this->toolsSinceReminder >= self::REMINDER_INTERVAL) {
            $this->toolsSinceReminder = 0;

            yield new ContextLine($this->reminderText());
        }

        yield StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The agent classified another program: it may write that reader too.
     */
    public function onShellCommandClassified(ShellCommandClassified $event): void
    {
        if (! $this->isRequestedProgram($event->program)) {
            $this->programs = [
                ...$this->programs,
                $event->program,
            ];
        }
    }

    /**
     * The agent wrote a program's reader: it is no longer reminded of it.
     */
    public function onShellCommandReaderWritten(ShellCommandReaderWritten $event): void
    {
        $remaining = array_diff($this->programs, [$event->program]);
        $this->programs = array_values($remaining);
    }

    // ----------[ Internals ]----------

    private function reminderText(): AgentText
    {
        return AgentText::of('core.processes.write_reader', ['programs' => implode(', ', $this->programs)]);
    }

    private function isRequestedProgram(string $program): bool
    {
        return in_array($program, $this->programs, true);
    }
}
