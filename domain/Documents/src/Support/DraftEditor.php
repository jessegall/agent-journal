<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Concerns\RefusesOtherDrafts;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftConflict;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentDraftResolver;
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

        #[Locked]
        private DocumentResolver $document,

        #[Resolver]
        private DocumentDraftResolver $draft,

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

        $document = $this->document->forReferenceWithCurrentRevision($target->documentKey())->resolve();

        $missing = DraftMissing::forDocument($document->number);
        $draft = $this->draft->withToken($document->id, $target->token)->refusing($missing)->one()->resolve();

        $this->assertDraftEditor($draft, $this->editors);
        $this->assertCurrentDraftVersion($draft, $target->expectedVersion);
        $draft->saveText($newText(DraftText::of($draft)));

        return $draft->reference($document);
    }
}
