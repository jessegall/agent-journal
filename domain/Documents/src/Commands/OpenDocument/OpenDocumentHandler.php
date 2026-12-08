<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\OpenDocument;

use App\Actors\ActorReference;
use App\Sessions\Contracts\SessionProvenance;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\DocumentRevisionReader;
use Domain\Documents\Support\RequestEditor;
use PhpOption\Option;

/**
 * Opens a draft of the document for the editor, or returns the one it holds, and puts an agent's new draft on its
 * stacks in the same transaction.
 */
final readonly class OpenDocumentHandler extends DocumentCommandHandler
{
    /**
     * @param  DocumentResolver<Document>  $document
     * @param  DocumentResolver<Option<Document>>  $held
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        #[Optional, Scoped(DocumentResolver::WITH_DRAFT_HELD_BY, 'actor', reset: true)]
        private DocumentResolver $held,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private SessionProvenance $provenance,

    ) {}

    public function handle(OpenDocumentCommand $command): DraftReference
    {
        $document = $this->document->resolve();

        $expectedRevision = $command->expectedRevision;

        if ($expectedRevision !== null) {
            $this->assertDocumentRevision($document, $expectedRevision);
        }

        $baseRevision = DocumentRevisionReader::current($document);

        return $this->openForEditor($document, $baseRevision, $command->actor());
    }

    private function openForEditor(Document $document, DocumentRevision $baseRevision, ActorReference $editor): DraftReference
    {
        $open = $document->open_draft;

        if ($open->isDefined()) {
            return $this->rejoined($open->get(), $document);
        }

        $heldElsewhere = $this->held->resolve();

        if ($heldElsewhere->isDefined()) {
            throw DraftHeld::elsewhere($heldElsewhere->get()->number);
        }

        $draft = $document->createDocumentDraft($baseRevision, $editor);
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
