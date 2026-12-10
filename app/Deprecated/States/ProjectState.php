<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Agents\Dtos\AgentText;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\PromptSubmitted;
use App\Agents\Inputs\SessionStarted;
use App\Deprecated\Projects\Events\ProjectRemovalRequested;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Data\SessionProjectVersion;
use App\Deprecated\Sessions\Events\SessionProjectAdmitted;
use App\Deprecated\Sessions\Events\SessionProjectChanged;
use App\Deprecated\Sessions\Events\SessionProjectReleased;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Attributes\StoredStateName;
use App\Deprecated\States\Contracts\AcknowledgesContextLine;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\PassiveState;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Data\ProjectAdmission;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\ContextLine;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\ProjectStart;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\States\AgentState;

/**
 * The project a session works in, from its first admitted turn until it leaves: it notifies the agent its folder as a
 * context line until a reply held it, and refuses every request to remove the project while the session holds it. It never wakes the agent and leaves it resting.
 *
 * @deprecated
 */
#[StateType('core.projects.project', schemaVersion: 1)]
final class ProjectState extends AgentState implements AcknowledgesContextLine, FinishingState, PassiveState, SubjectState, UniqueSubjectState
{
    private const string RECEIPT_KEY = 'core.projects.arrived';

    private int|null $lastNotifiedRevision = null;

    private readonly string $agentId;

    private readonly string $sessionId;

    private readonly string $projectId;

    private string $folder;

    private int $assignmentRevision;

    private ProjectAdmission|null $admission = null;

    #[StoredStateName('released')]
    private bool $isReleased = false;

    public function __construct(ProjectStart $start)
    {
        $this->agentId = $start->target->agentId;
        $this->sessionId = $start->target->sessionId;
        $this->projectId = $start->projectId;
        $this->folder = $start->folder;
        $this->assignmentRevision = $start->assignmentRevision;

        if ($start->admissionId !== null) {
            $this->admission = ProjectAdmission::from([
                'id' => $start->admissionId,
                'revision' => $start->assignmentRevision,
                'folder' => $start->folder,
            ]);
        }
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->projectId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Project::linkType(), $this->projectId);
    }

    public function isFinished(): bool
    {
        return $this->isReleased;
    }

    public function acknowledgeContextLine(string $receiptKey): void
    {
        if ($receiptKey === self::RECEIPT_KEY) {
            $this->lastNotifiedRevision = $this->revision();
        }
    }

    // ----------[ Hooks ]----------

    public function onSessionStarted(SessionStarted $input): ContextLine|StateReplyDecision
    {
        return $this->arrival();
    }

    public function onPromptSubmitted(PromptSubmitted $input): ContextLine|StateReplyDecision
    {
        return $this->arrival();
    }

    public function onContextCompacted(ContextCompacted $input): ContextLine|StateReplyDecision
    {
        $this->lastNotifiedRevision = null;

        return $this->arrival();
    }

    // ----------[ Events ]----------

    /**
     * The owner asks to remove a project: this session refuses for its own, and lets any other pass.
     */
    public function onProjectRemovalRequested(ProjectRemovalRequested $event): void
    {
        $this->reply($event->projectId === $this->projectId, $event);
    }

    public function onSessionProjectAdmitted(SessionProjectAdmitted $event): void
    {
        $this->applySnapshot($event->version, $event->folder);
    }

    public function onSessionProjectChanged(SessionProjectChanged $event): void
    {
        $this->applySnapshot($event->version, $event->folder);
    }

    public function onSessionProjectReleased(SessionProjectReleased $event): void
    {
        $version = $event->version;

        $held = $this->admission;
        $isRetiringOlderWork = $held !== null && ($version->recordId !== $held->id || $version->revision <= $held->revision);

        if ($this->shouldIgnoreProjectVersion($version, $isRetiringOlderWork)) {
            return;
        }

        $this->isReleased = ! AgentSessionResolver::one($this->sessionId)->resolve()->holdsProject($this->projectId);
    }

    // ----------[ Internals ]----------

    private function applySnapshot(SessionProjectVersion $version, string $folder): void
    {
        $held = $this->admission;
        $isSeen = $held !== null && $version->recordId === $held->id && $version->revision <= $held->revision;

        if ($this->hasSeenOrSupersededProjectVersion($isSeen, $version)) {
            return;
        }

        $this->admission = ProjectAdmission::from([
            'id' => $version->recordId,
            'revision' => $version->revision,
            'folder' => $folder,
        ]);

        $this->lastNotifiedRevision = null;
    }

    private function matches(SessionProjectVersion $version): bool
    {
        return $version->sessionId === $this->sessionId && $version->projectId === $this->projectId;
    }

    private function target(): StackTarget
    {
        return new StackTarget($this->agentId, $this->sessionId);
    }

    private function reply(bool $isHeld, ProjectRemovalRequested $event): void
    {
        if ($isHeld) {
            $event->refuse($this->target());

            return;
        }

        $event->allow($this->target());
    }

    /**
     * The folder, as a line the next reply carries, until a reply held it at this revision.
     */
    private function arrival(): ContextLine|StateReplyDecision
    {
        if ($this->hasNotifiedCurrentRevision()) {
            return StateReplyDecision::delegate();
        }

        $folder = $this->admission === null ? $this->folder : $this->admission->folder;
        $agentText = AgentText::of('core.projects.arrived', ['folder' => $folder]);

        return new ContextLine($agentText, self::RECEIPT_KEY);
    }

    private function revision(): int
    {
        if ($this->admission === null) {
            return $this->assignmentRevision;
        }

        return $this->admission->revision;
    }

    private function hasNotifiedCurrentRevision(): bool
    {
        return $this->lastNotifiedRevision === $this->revision();
    }

    private function shouldIgnoreProjectVersion(
        SessionProjectVersion $version,
        bool $isRetiringOlderWork,
    ): bool {
        return ! $this->matches($version) || $isRetiringOlderWork;
    }

    private function hasSeenOrSupersededProjectVersion(
        bool $isSeen,
        SessionProjectVersion $version,
    ): bool {
        return $isSeen || ! $this->matches($version) || ! AgentSessionResolver::one($version->sessionId)->resolve()->holdsProjectVersion($version);
    }
}
