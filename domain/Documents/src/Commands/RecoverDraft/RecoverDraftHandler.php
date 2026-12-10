<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Bus\Concerns\InteractsWithBus;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Exceptions\DraftMissing;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Generator;

/**
 * Opens the document at the checked revision while no one holds it, then writes the retained text in one edit.
 */
final readonly class RecoverDraftHandler extends DocumentCommandHandler
{
    use InteractsWithBus;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('draft.documentId'), Lock]
        private DocumentResolver $document,

    ) {}

    /**
     * @return Generator<int, OpenDocumentCommand|WriteDraftTextCommand, mixed, DraftReference>
     */
    public function handle(RecoverDraftCommand $command): Generator
    {
        $document = $this->document->resolve();

        $missing = DraftMissing::unavailable();
        $draft = $document->retainedDraftOf($command->draft->draftId)->getOrThrow($missing);

        $this->assertNotHeld($document);

        $documentId = $document->id;

        $opened = yield from $this->childResult(new OpenDocumentCommand($documentId, $command->expectedRevision));

        $target = new DraftTarget($documentId, $opened->token, $opened->version);

        return yield from $this->childResult(new WriteDraftTextCommand($target, $draft->workingText));
    }

    /**
     * @throws DraftHeld
     */
    private function assertNotHeld(Document $document): void
    {
        $open = $document->open_draft;

        if ($open->isDefined()) {
            throw DraftHeld::byOther($open->get()->holderLabel);
        }
    }
}
