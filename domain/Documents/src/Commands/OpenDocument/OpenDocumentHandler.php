<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\OpenDocument;

use App\Actors\ActorReference;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RequestEditor;

/**
 * Opens a draft of the document for the editor, or returns the one it holds, and puts an agent's new draft on its
 * stacks in the same transaction.
 */
final readonly class OpenDocumentHandler extends DocumentCommandHandler
{
    public function __construct(
        private RequestEditor $editors,
        private SessionProvenance $provenance,
        #[Resolver]
        private DocumentResolver $documentResolver,
    ) {}

    public function handle(OpenDocumentCommand $command): DraftReference
    {
        $document = $this->documentResolver->lockedForEditing(RecordReference::idOrNumber($command->documentNumber))->resolve();

        if ($command->expectedRevision !== null) {
            $this->assertDocumentRevision($document, $command->expectedRevision);
        }

        $baseRevision = DocumentRevision::findCurrentOf($document);

        $editor = $this->editors->editor();

        return $this->openForEditor($document, $baseRevision, $editor);
    }

    private function openForEditor(Document $document, DocumentRevision $baseRevision, ActorReference $editor): DraftReference
    {
        $held = DocumentDraft::query()->ofDocument($document->id)->first();

        if ($held !== null) {
            if (! $this->editors->isEditing($held)) {
                throw DraftHeld::byOther($held->holderLabel);
            }

            return $held->reference($document);
        }

        $otherDocumentDraft = DocumentDraft::query()->withDocument()->withAuthorType(
            $editor->type,
        )->ofAuthor($editor->id)->first();

        if ($otherDocumentDraft !== null) {
            throw DraftHeld::elsewhere($otherDocumentDraft->document->number);
        }

        $draft = DocumentDraft::create($document, $baseRevision, $editor);
        $this->provenance->record($draft);

        return $draft->reference($document);
    }
}
