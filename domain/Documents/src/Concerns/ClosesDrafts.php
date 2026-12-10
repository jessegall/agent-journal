<?php

declare(strict_types=1);

namespace Domain\Documents\Concerns;

use Domain\Documents\Data\CloseResult;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\RequestEditor;

/**
 * Finds the draft a close is for under its document's lock: a close already recorded for the token answers with its
 * outcome, otherwise the draft at the expected version is the one the handler closes.
 *
 * @property-read RequestEditor $editors
 *
 * @deprecated
 */
trait ClosesDrafts
{
    use RefusesOtherDrafts;

    /**
     * The editor closes their own draft.
     */
    private function closeOwnedDraft(Document $document, DraftTarget $target): CloseResult|DocumentDraft
    {
        return $this->closeTargetDraft(
            $document,
            $target,
            fn (DocumentDraft $draft) => $this->assertDraftEditor($draft, $this->editors),
        );
    }

    /**
     * A user closes someone else's abandoned draft; the revision keeps the draft's author.
     */
    private function recoverDraft(Document $document, DraftTarget $target): CloseResult|DocumentDraft
    {
        return $this->closeTargetDraft($document, $target, fn () => null);
    }

    /**
     * The close already recorded for the target's token, or the draft at the expected version that closes now.
     *
     * @param  callable(DocumentDraft): mixed  $requireCloser
     */
    private function closeTargetDraft(
        Document $document,
        DraftTarget $target,
        callable $requireCloser,
    ): CloseResult|DocumentDraft {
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

        return $draft;
    }

    /**
     * Whether the close was recorded already, so nothing is left to close.
     *
     * @phpstan-assert-if-true CloseResult $closing
     */
    private function isClosed(CloseResult|DocumentDraft $closing): bool
    {
        return $closing instanceof CloseResult;
    }
}
