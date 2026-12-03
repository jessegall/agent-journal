<?php

declare(strict_types=1);

namespace Domain\Documents\Support\States;

use App\Agents\Data\AgentText;
use App\Agents\Inputs\ContextCompacted;
use App\Agents\Inputs\StopRequested;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Decisions\ContextLine;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Documents\Contracts\DraftEvent;
use Domain\Documents\Events\DocumentClosed;
use Domain\Documents\Events\DocumentDraftSaved;
use Domain\Documents\Events\DraftKept;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\States\StartPayloads\DocumentEditStart;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent's open draft of a document, followed by the draft's own id, so a fact about an older draft never ends a
 * reopened one. It names the draft after a compaction, holds the agent's stop until it closes or repairs it (a repeated
 * stop passes), and ends once that draft is closed or kept for repair.
 */
#[StateType('documents.edit', schemaVersion: 1)]
final class EditDocumentState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueSubjectState
{
    private bool $isClosed = false;

    private int $version;

    private readonly string $draftId;

    private readonly int $number;

    public function __construct(DocumentEditStart $start)
    {
        $this->draftId = $start->draftId;
        $this->number = $start->number;
        $this->version = $start->version;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->draftId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(DocumentDraft::linkType(), $this->draftId);
    }

    public function isFinished(): bool
    {
        return $this->isClosed;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some($this->draftText());
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof DraftEvent || $event->draftId === $this->draftId;
    }

    // ----------[ Hooks ]----------

    public function onContextCompacted(ContextCompacted $input): ContextLine
    {
        return new ContextLine($this->draftText());
    }

    public function onStopRequested(StopRequested $input): Decision
    {
        if ($input->stop->isAfterRefusedStop) {
            return Decision::delegate();
        }

        return Decision::deny($this->draftText());
    }

    // ----------[ Events ]----------

    public function onDocumentDraftSaved(DocumentDraftSaved $event): void
    {
        $this->version = max($this->version, $event->version);
    }

    public function onDocumentClosed(DocumentClosed $event): void
    {
        $this->isClosed = true;
    }

    public function onDraftKept(DraftKept $event): void
    {
        $this->isClosed = true;
    }

    // ----------[ Internals ]----------

    private function draftText(): AgentText
    {
        return AgentText::of('documents.close_draft', ['number' => $this->number, 'version' => $this->version]);
    }
}
