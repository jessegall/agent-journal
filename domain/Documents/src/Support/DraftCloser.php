<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Actors\Contracts\Actor;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Concerns\RefusesOtherDrafts;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Exceptions\DraftMarkdownInvalid;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentClose;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\DocumentCloseResolver;
use Domain\Documents\Resolvers\DocumentDraftResolver;
use Domain\Documents\Resolvers\DocumentResolver;

/**
 * Closes a draft under its document's lock, the one way every close goes: a close already recorded for the token
 * answers with its outcome, otherwise the draft at the expected version closes into a revision when it changed. The
 * close record takes the final revision number from here, and each row raises its own fact.
 */
final readonly class DraftCloser
{
    use RefusesOtherDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private DocumentResolver $document,

        #[Resolver]
        private DocumentDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private SessionProvenance $provenance,

    ) {}

    /**
     * The editor closes their own draft.
     */
    public function closeOwned(DraftTarget $target): CloseResult
    {
        return $this->closeTarget(
            $target,
            fn (DocumentDraft $draft) => $this->assertDraftEditor($draft, $this->editors),
            CloseCause::Author,
            null,
            null,
        );
    }

    /**
     * A user closes someone else's abandoned draft; the revision keeps the draft's author.
     */
    public function recover(DraftTarget $target, Actor $user, string $reason): CloseResult
    {
        return $this->closeTarget($target, fn () => null, CloseCause::Recovery, $user, $reason);
    }

    /**
     * Closes the draft of a session that ended, inside the transaction that ended it.
     */
    public function closeEnded(DocumentDraft $draft): void
    {
        $document = $this->document->forReferenceWithCurrentRevision($draft->document->number)->resolve();
        $stillHeld = $this->draft->option($draft->id)->resolve();

        if ($stillHeld->isEmpty()) {
            return;
        }

        $held = $stillHeld->get();

        try {
            $this->closeLocked($document, $held, CloseCause::Lifecycle, null, null);
        } catch (DraftMarkdownInvalid $invalid) {
            $kept = RetainedDraft::create($held, $invalid->getMessage());
            $this->provenance->inherit($kept, $held);
            $held->delete();
        }
    }

    /**
     * @param  callable(DocumentDraft): mixed  $requireCloser
     */
    private function closeTarget(
        DraftTarget $target,
        callable $requireCloser,
        CloseCause $cause,
        Actor|null $closer,
        string|null $reason,
    ): CloseResult {
        $document = $this->document->forReferenceWithCurrentRevision($target->documentKey())->resolve();
        $closed = DocumentCloseResolver::withToken($document->id, $target->token)->optional()->resolve();

        if ($closed->isDefined()) {
            return $closed->get()->result;
        }

        $missing = DraftMissing::forDocument($document->number);
        $draft = $this->draft->withToken($document->id, $target->token)->refusing($missing)->one()->resolve();

        $requireCloser($draft);

        if ($target->expectedVersion !== null) {
            $this->assertCurrentDraftVersion($draft, $target->expectedVersion);
        }

        return $this->closeLocked($document, $draft, $cause, $closer, $reason);
    }

    private function closeLocked(
        Document $document,
        DocumentDraft $draft,
        CloseCause $cause,
        Actor|null $closer,
        string|null $reason,
    ): CloseResult {
        MarkdownCheck::publication($draft->body);
        $base = DocumentRevisionReader::current($document);

        if (! $draft->hasChangesFrom($base)) {
            $close = DocumentClose::create($document, $draft, $base->number, $cause, $closer, $reason, false);
            $draft->delete();

            return $close->result;
        }

        $revision = DocumentRevision::create(
            $document,
            $draft->title,
            $draft->abstract,
            $draft->body,
            $draft->author_type,
            $draft->author_id,
        );

        $close = DocumentClose::create($document, $draft, $revision->number, $cause, $closer, $reason, true);
        $document->publish($revision);
        $this->provenance->inherit($revision, $draft);
        $draft->delete();

        return $close->result;
    }
}
