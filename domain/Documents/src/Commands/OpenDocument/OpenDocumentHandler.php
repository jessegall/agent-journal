<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\OpenDocument;

use App\Actors\ActorReference;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\DocumentDraftResolver;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\DocumentRevisionReader;
use Domain\Documents\Support\RequestEditor;

/**
 * Opens a draft of the document for the editor, or returns the one it holds, and puts an agent's new draft on its
 * stacks in the same transaction.
 */
final readonly class OpenDocumentHandler extends DocumentCommandHandler
{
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

    public function handle(OpenDocumentCommand $command): DraftReference
    {
        $document = $this->document->forReferenceWithCurrentRevision(RecordReference::idOrNumber($command->documentNumber))->resolve();

        if ($command->expectedRevision !== null) {
            $this->assertDocumentRevision($document, $command->expectedRevision);
        }

        $baseRevision = DocumentRevisionReader::current($document);

        $editor = $this->editors->editor();

        return $this->openForEditor($document, $baseRevision, $editor);
    }

    private function openForEditor(Document $document, DocumentRevision $baseRevision, ActorReference $editor): DraftReference
    {
        $open = $this->draft->forDocument($document->id)->optional()->resolve();

        if ($open->isDefined()) {
            return $this->rejoined($open->get(), $document);
        }

        $heldElsewhere = $this->draft->heldBy($editor)->optional()->resolve();

        if ($heldElsewhere->isDefined()) {
            throw DraftHeld::elsewhere($heldElsewhere->get()->document->number);
        }

        $draft = DocumentDraft::create($document, $baseRevision, $editor);
        $this->provenance->record($draft);

        return $draft->reference($document);
    }

    /**
     * The editor's own open draft, taken up again; a draft another editor holds refuses the open.
     */
    private function rejoined(DocumentDraft $held, Document $document): DraftReference
    {
        if (! $this->editors->isEditing($held)) {
            throw DraftHeld::byOther($held->holder_label);
        }

        return $held->reference($document);
    }
}
