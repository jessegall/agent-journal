<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Bus\Child;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Repositories\Support\DraftReader;
use Domain\Documents\Resolvers\DocumentDraftResolver;
use Domain\Documents\Resolvers\DocumentResolver;
use Generator;

/**
 * Opens the document at the checked revision while no one holds it, then writes the retained text in one edit.
 */
final readonly class RecoverDraftHandler extends DocumentCommandHandler
{
    public function __construct(
        private DraftReader $drafts,
        #[Locked]
        private DocumentResolver $documentResolver,
        #[Resolver]
        private DocumentDraftResolver $documentDraftResolver,
    ) {}

    /**
     * @return Generator<int, OpenDocumentCommand|WriteDraftTextCommand, mixed, DraftReference>
     */
    public function handle(RecoverDraftCommand $command): Generator
    {
        $draft = $this->drafts->requireReadable($command->draftId);
        $document = $this->documentResolver->forReferenceWithCurrentRevision($draft->document_id)->resolve();
        $open = $this->documentDraftResolver->forDocument($document->id)->optional()->resolve();

        if ($open->isDefined()) {
            throw DraftHeld::byOther($open->get()->holderLabel);
        }

        $opened = (yield from Child::run(new OpenDocumentCommand($document->id, $command->expectedRevision)))->get();
        $target = new DraftTarget($document->id, $opened->token, $opened->version);

        return (yield from Child::run(new WriteDraftTextCommand($target, $draft->workingText)))->get();
    }
}
