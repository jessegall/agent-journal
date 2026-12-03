<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Agents\Enums\ProjectAccess;
use App\Projects\Events\ProjectAccessChangeRequested;
use App\Projects\Events\ProjectRemovalRequested;
use App\States\Attributes\StateType;
use App\States\Contracts\AcknowledgesContextLines;
use App\States\Contracts\Work\PassiveState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueState;
use App\States\Data\StackTarget;
use App\States\Decisions\ContextLine;
use App\States\References\SubjectReference;
use App\States\StartPayloads\ProjectStart;
use App\Support\Decisions\Decision;
use App\Support\Inputs\ContextCompacted;
use App\Support\Inputs\PromptSubmitted;
use App\Support\Inputs\SessionStarted;

/**
 * The project a session works in, from its first admitted turn until it leaves: it notifies the agent its folder and
 * access as a context line until a reply held it, and refuses every request to remove the project or change its
 * access while the session holds it. It never wakes the agent and leaves it resting.
 */
#[StateType('core.projects.project', schemaVersion: 1)]
final class ProjectState extends AgentState implements AcknowledgesContextLines, PassiveState, SubjectState, UniqueState
{
    private const string RECEIPT_KEY = 'core.projects.arrived';

    private int|null $lastToldRevision = null;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $projectId;

    private readonly string $folder;

    private readonly string $access;

    private readonly int $assignmentRevision;

    public function __construct(ProjectStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->projectId = $start->projectId;
        $this->folder = $start->folder;
        $this->access = $start->access->value;
        $this->assignmentRevision = $start->assignmentRevision;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->projectId, 0);
    }

    public function acknowledgeContextLine(string $receiptKey): void
    {
        if ($receiptKey === self::RECEIPT_KEY) {
            $this->lastToldRevision = $this->assignmentRevision;
        }
    }

    // ----------[ Hooks ]----------

    public function onSessionStarted(SessionStarted $input): ContextLine|Decision
    {
        return $this->arrival();
    }

    public function onPromptSubmitted(PromptSubmitted $input): ContextLine|Decision
    {
        return $this->arrival();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine|Decision
    {
        $this->lastToldRevision = null;

        return $this->arrival();
    }

    // ----------[ Events ]----------

    /**
     * The owner asks to remove a project: this session refuses for its own, and lets any other pass.
     */
    public function onProjectRemovalRequested(ProjectRemovalRequested $event): void
    {
        $this->answer($event->projectId === $this->projectId, $event);
    }

    /**
     * The owner asks to change an agent's access to a project: this session refuses for its own, and lets any other
     * pass.
     */
    public function onProjectAccessChangeRequested(ProjectAccessChangeRequested $event): void
    {
        $this->answer($event->projectId === $this->projectId, $event);
    }

    // ----------[ Internals ]----------

    private function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }

    private function answer(bool $isHeld, ProjectRemovalRequested|ProjectAccessChangeRequested $event): void
    {
        if ($isHeld) {
            $event->refuse($this->target());

            return;
        }

        $event->allow($this->target());
    }

    /**
     * The folder and access, as a line the next reply carries, until a reply held it at this revision.
     */
    private function arrival(): ContextLine|Decision
    {
        if ($this->lastToldRevision === $this->assignmentRevision) {
            return Decision::delegate();
        }

        $agentText = AgentText::of('core.projects.arrived', [
            'folder' => $this->folder,
            'access' => ProjectAccess::from($this->access)->words(),
        ]);

        return new ContextLine($agentText, self::RECEIPT_KEY);
    }
}
