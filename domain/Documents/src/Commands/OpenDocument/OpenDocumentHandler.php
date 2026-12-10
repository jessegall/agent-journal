<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\OpenDocument;

use App\Bus\Attributes\Atomic;
use App\Sessions\Commands\LinkSessionOrigin\LinkSessionOriginCommand;
use App\Sessions\Contracts\CurrentSession;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\RecordsSessionOrigins;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RequestEditor;
use Generator;
use PhpOption\Option;

/**
 * Opens a draft of the document for the editor, or returns the one it holds, and puts an agent's new draft on its
 * stacks in the same transaction.
 *
 * @deprecated
 */
#[Atomic]
final readonly class OpenDocumentHandler extends DocumentCommandHandler
{
    use RecordsSessionOrigins;

    /**
     * @param  DocumentResolver<Document>  $document
     * @param  DocumentResolver<Option<Document>>  $held
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft')]
        private DocumentResolver $document,

        #[Optional]
        private DocumentResolver $held,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private CurrentSession $currentSession,

    ) {}

    /**
     * @return Generator<int, LinkSessionOriginCommand, mixed, DraftReference>
     */
    public function handle(OpenDocumentCommand $command): Generator
    {
        $document = $this->document->withReference(RecordReference::idOrNumber($command->documentNumber))->resolve();

        $expectedRevision = $command->expectedRevision;

        if ($expectedRevision !== null) {
            $this->assertDocumentRevision($document, $expectedRevision);
        }

        $document->assertHasCurrentRevision();

        $baseRevision = $document->currentRevision;
        $open = $document->open_draft;

        if ($open->isDefined()) {
            return $this->rejoined($open->get(), $document);
        }

        $heldElsewhere = $this->held->withDraftHeldBy($command->actor())->resolve();

        if ($heldElsewhere->isDefined()) {
            throw DraftHeld::elsewhere($heldElsewhere->get()->number);
        }

        $draft = $document->createDocumentDraft($baseRevision, $command->actor());

        foreach ($this->sessionOriginLinksOf($draft) as $link) {
            yield $link;
        }

        return $draft->reference($document);
    }

    /**
     * The editor's own open draft, taken up again; a draft another editor holds refuses the open.
     */
    private function rejoined(DocumentDraft $held, Document $document): DraftReference
    {
        if (! $held->isEditingIn($this->editors->editor(), $this->editors->profileSessionId())) {
            throw DraftHeld::byOther($held->holder_label);
        }

        return $held->reference($document);
    }
}
