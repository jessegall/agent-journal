<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Concerns\RefusesOtherDrafts;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;

/**
 * The one flow every draft edit follows: lock the document, find this editor's draft by its token, check the
 * version, change the text and save it as the next version.
 */
final readonly class DraftEditor
{
    use RefusesOtherDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,

    ) {}

    /**
     * @param  callable(DraftText): DraftText  $newText  the draft's text after the edit
     */
    public function saveEdit(DraftTarget $target, callable $newText): DraftReference
    {
        if ($target->expectedVersion === null) {
            throw DraftConflict::withoutVersion();
        }

        $document = $this->document->forReferenceWithCurrentRevision($target->documentKey())->locked()->resolve();

        $draft = $this->readTargetDraft($document, $target);

        $this->assertDraftEditor($draft, $this->editors);
        $this->assertCurrentDraftVersion($draft, $target->expectedVersion);
        $this->applyDraftText($draft, $newText);

        return $draft->reference($document);
    }

    private function readTargetDraft(Document $document, DraftTarget $target): DocumentDraft
    {
        $missing = DraftMissing::forDocument($document->number);

        return $document->draftWithToken($target->token)->getOrThrow($missing);
    }

    /** @param callable(DraftText): DraftText $newText */
    private function applyDraftText(DocumentDraft $draft, callable $newText): void
    {
        $current = DraftText::of($draft);
        $edited = $newText($current);
        $draft->saveText($edited);
    }
}
