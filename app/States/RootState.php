<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Sessions\Events\SessionSkillsHanded;
use App\Skills\Commands\AskSkillRead\AskSkillReadCommand;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\BaseState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\SessionStart;
use Generator;

/**
 * The permanent bottom of every session's stack: it gives the agent the journal's own guide, how and when to run its
 * commands, at each session start and after each compaction, so the agent knows it again whatever its context lost;
 * it asks the agent, at its next hook, to read whole the mandatory skills its session was handed; and it refuses a
 * plain shell line that runs a test or a build, which start_process runs.
 */
#[StateType('core.root', schemaVersion: 1)]
final class RootState extends AgentState implements BaseState, SubjectState, UniqueState
{
    /**
     * The mandatory skills handed to the session that its agent has not been asked to read yet.
     *
     * @var list<string>
     */
    private array $unaskedMandatoryKeys = [];

    private readonly string $sessionId;

    public function __construct(SessionStart $start)
    {
        $this->sessionId = $start->target->sessionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->sessionId, 0);
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof SessionSkillsHanded || $event->sessionId === $this->sessionId;
    }

    // ----------[ Hooks ]----------

    /**
     * @return Generator<int, ContextLine|AskSkillReadCommand>
     */
    public function onSessionStarted(SessionStarted $input): Generator
    {
        yield $this->guide();

        yield from $this->askMandatoryReads();
    }

    /**
     * A turn begins: mandatory skills handed since the last ask are asked for now, in the agent's own name.
     *
     * @return Generator<int, AskSkillReadCommand|Decision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        yield from $this->askMandatoryReads();

        yield Decision::delegate();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine
    {
        return $this->guide();
    }

    /**
     * A plain shell line with a test or a build in it is refused whole, before any part runs: those go through
     * start_process, one command at a time.
     */
    public function onShellCommandRequested(ShellCommandRequested $input): Decision
    {
        if ($input->command->needsStartProcess()) {
            return Decision::deny('core.root.start_process_only');
        }

        return Decision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The session was handed its skills at its first run: its mandatory ones are kept until the agent's next hook asks
     * for them, as only the agent's own call may put the reading state on its stack.
     */
    public function onSessionSkillsHanded(SessionSkillsHanded $event): void
    {
        $this->unaskedMandatoryKeys = $event->mandatoryKeys;
    }

    // ----------[ Internals ]----------

    /**
     * @return Generator<int, AskSkillReadCommand>
     */
    private function askMandatoryReads(): Generator
    {
        if ($this->unaskedMandatoryKeys !== []) {
            yield new AskSkillReadCommand($this->sessionId, $this->unaskedMandatoryKeys);
            $this->unaskedMandatoryKeys = [];
        }
    }

    private function guide(): ContextLine
    {
        return new ContextLine('core.root.guide');
    }
}
