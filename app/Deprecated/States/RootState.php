<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Commands\RecordActivity\RecordActivityCommand;
use App\Agents\Enums\ActivityType;
use App\Agents\Inputs\AgentNarrated;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Agents\Inputs\ShellCommandRequested;
use App\Deprecated\Sessions\Events\SessionSkillsHanded;
use App\Deprecated\Skills\Commands\RequestSkillRead\RequestSkillReadCommand;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Contracts\Work\BaseState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueState;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\SessionStart;
use Generator;
use App\Deprecated\States\AgentState;

/**
 * The permanent bottom of every session's stack: it gives the journal's guide at each start and compaction, asks at
 * the agent's next hook for the mandatory skills it was handed to be read whole, and refuses a plain shell line that
 * runs a test or a build, which start_process runs.
 *
 * @deprecated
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
     * @return Generator<int, ContextLine|RequestSkillReadCommand>
     */
    public function onSessionStarted(SessionStarted $input): Generator
    {
        yield $this->guide();

        if ($this->hasUnaskedRequirements()) {
            yield $this->mandatoryReadsRequest();
        }
    }

    /**
     * A turn begins: mandatory skills handed since the last ask are asked for now, in the agent's own name.
     *
     * @return Generator<int, RequestSkillReadCommand|StateReplyDecision>
     */
    public function onPromptSubmitted(PromptSubmitted $input): Generator
    {
        if ($this->hasUnaskedRequirements()) {
            yield $this->mandatoryReadsRequest();
        }

        yield StateReplyDecision::delegate();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine
    {
        return $this->guide();
    }

    /**
     * A plain shell line with a test or a build in it is refused whole, before any part runs: those go through
     * start_process, one command at a time.
     */
    public function onShellCommandRequested(ShellCommandRequested $input): StateReplyDecision
    {
        if ($input->command->needsStartProcess()) {
            return StateReplyDecision::deny('core.root.start_process_only');
        }

        return StateReplyDecision::delegate();
    }

    public function onAgentNarrated(AgentNarrated $input): RecordActivityCommand
    {
        $narrator = ActorReference::forAgent($input->hook->agentId);

        return new RecordActivityCommand($narrator, ActivityType::Narrated, $input->text);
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
     * The ask for the mandatory skills not asked for yet, which are asked for no more after it.
     */
    private function mandatoryReadsRequest(): RequestSkillReadCommand
    {
        $request = new RequestSkillReadCommand($this->sessionId, $this->unaskedMandatoryKeys);
        $this->unaskedMandatoryKeys = [];

        return $request;
    }

    private function guide(): ContextLine
    {
        return new ContextLine('core.root.guide');
    }

    /** @phpstan-assert-if-true !array{} $this->unaskedMandatoryKeys */
    private function hasUnaskedRequirements(): bool
    {
        return $this->unaskedMandatoryKeys !== [];
    }
}
