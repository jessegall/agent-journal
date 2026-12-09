<?php

declare(strict_types=1);

namespace Domain\Documents\Concerns;

use App\Actors\Contracts\Actor;
use App\Sessions\Concerns\RecordsSessionOrigins;
use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\MarkdownValidator;
use Domain\Documents\Support\RequestEditor;

/**
 * Closes a draft under its document's lock, the one way every close goes: a close already recorded for the token
 * answers with its outcome, otherwise the draft at the expected version closes into a revision when it changed.
 *
 * @property-read RequestEditor $editors
 * @property-read CurrentSession $currentSession
 */
trait ClosesDrafts
{
    use RecordsSessionOrigins;
    use RefusesOtherDrafts;

    /**
     * The editor closes their own draft.
     */
    private function closeOwnedDraft(Document $document, DraftTarget $target): CloseResult
    {
        return $this->closeTargetDraft(
            $document,
            $target,
            fn (DocumentDraft $draft) => $this->assertDraftEditor($draft, $this->editors),
            CloseCause::Author,
        );
    }

    /**
     * A user closes someone else's abandoned draft; the revision keeps the draft's author.
     */
    private function recoverDraft(Document $document, DraftTarget $target, Actor $user, string $reason): CloseResult
    {
        return $this->closeTargetDraft($document, $target, fn () => null, CloseCause::Recovery, $user, $reason);
    }

    /**
     * Closes the draft of a session that ended, inside the transaction that ended it.
     */
    private function closeEndedDraft(DocumentDraft $draft): void
    {
        $document = DocumentResolver::one($draft->document->id)->locked()->resolve();
        $stillHeld = $document->open_draft->filter(static fn (DocumentDraft $open) => $open->id === $draft->id);

        if ($stillHeld->isEmpty()) {
            return;
        }

        $held = $stillHeld->get();

        $this->closeDraftAfterLifecycle($document, $held);
    }

    /**
     * @param  callable(DocumentDraft): mixed  $requireCloser
     */
    private function closeTargetDraft(
        Document $document,
        DraftTarget $target,
        callable $requireCloser,
        CloseCause $cause,
        Actor|null $closer = null,
        string|null $reason = null,
    ): CloseResult {
        $closed = $document->closeWithToken($target->token);

        if ($closed->isDefined()) {
            return $closed->get()->result;
        }

        $missing = DraftMissing::forDocument($document->number);
        $draft = $document->draftWithToken($target->token)->getOrThrow($missing);

        $requireCloser($draft);

        if ($target->expectedVersion !== null) {
            $this->assertCurrentDraftVersion($draft, $target->expectedVersion);
        }

        return $this->closeLockedDraft($document, $draft, $cause, $closer, $reason);
    }

    private function closeLockedDraft(
        Document $document,
        DocumentDraft $draft,
        CloseCause $cause,
        Actor|null $closer = null,
        string|null $reason = null,
    ): CloseResult {
        MarkdownValidator::publication($draft->body);
        $document->assertHasCurrentRevision();
        $base = $document->currentRevision;

        if (! $draft->hasChangesFrom($base)) {
            $close = $document->createDocumentClose($draft, $base->number, $cause, $closer, $reason, false);
            $document->deleteDocumentDraft();

            return $close->result;
        }

        $revision = $document->createDocumentRevision($draft->title,
            $draft->abstract,
            $draft->body,
            $draft->author_type,
            $draft->author_id);

        $close = $document->createDocumentClose($draft, $revision->number, $cause, $closer, $reason, true);
        $document->publish($revision);
        $this->inheritSessionOrigins($revision, $draft);
        $document->deleteDocumentDraft();

        return $close->result;
    }

    private function closeDraftAfterLifecycle(Document $document, DocumentDraft $held): void
    {
        try {
            $this->closeLockedDraft($document, $held, CloseCause::Lifecycle);
        } catch (DraftMarkdownInvalid $invalid) {
            $kept = $document->createRetainedDraft($held, $invalid->getMessage());
            $this->inheritSessionOrigins($kept, $held);
            $document->deleteDocumentDraft();
        }
    }
}
