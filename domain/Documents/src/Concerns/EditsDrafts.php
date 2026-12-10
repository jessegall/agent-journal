<?php

declare(strict_types=1);

namespace Domain\Documents\Concerns;

use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Support\DraftText;
use Domain\Documents\Support\RequestEditor;

/**
 * The one flow every draft edit follows: find this editor's draft, check its version and save the changed text. The
 * class using it takes a RequestEditor named editors.
 *
 * @property-read RequestEditor $editors
 *
 * @deprecated
 */
trait EditsDrafts
{
    use RefusesOtherDrafts;

    /**
     * @param  callable(DraftText): DraftText  $newText  the draft's text after the edit
     */
    private function saveDraftEdit(Document $document, DraftTarget $target, callable $newText): DraftReference
    {
        $draft = $this->checkedDraftOf($document, $target);

        $this->applyDraftEdit($draft, $newText);

        return $draft->reference($document);
    }

    /**
     * This editor's draft of the target, at the version the edit was made against.
     */
    private function checkedDraftOf(Document $document, DraftTarget $target): DocumentDraft
    {
        if ($target->expectedVersion === null) {
            throw DraftConflict::withoutVersion();
        }

        $draft = $this->targetDraftOf($document, $target);

        $this->assertDraftEditor($draft, $this->editors);
        $this->assertCurrentDraftVersion($draft, $target->expectedVersion);

        return $draft;
    }

    private function targetDraftOf(Document $document, DraftTarget $target): DocumentDraft
    {
        $missing = DraftMissing::forDocument($document->number);

        return $document->draftWithToken($target->token)->getOrThrow($missing);
    }

    /**
     * @param  callable(DraftText): DraftText  $newText
     */
    private function applyDraftEdit(DocumentDraft $draft, callable $newText): void
    {
        $current = DraftText::of($draft);
        $edited = $newText($current);
        $draft->saveText($edited);
    }
}
