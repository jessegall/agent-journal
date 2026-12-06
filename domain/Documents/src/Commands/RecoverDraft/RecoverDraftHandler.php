<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Repositories\Support\DraftReader;
use Domain\Documents\Resolvers\DocumentResolver;
use Generator;

/**
 * Opens the document at the checked revision while no one holds it, then writes the retained text in one edit.
 */
final readonly class RecoverDraftHandler extends DocumentCommandHandler
{
    public function __construct(private DraftReader $drafts, #[Resolver] private DocumentResolver $documentResolver) {}

    /**
     * @return Generator<int, OpenDocumentCommand|WriteDraftTextCommand, mixed, DraftReference>
     */
    public function handle(RecoverDraftCommand $command): Generator
    {
        $draft = $this->drafts->requireReadable($command->draftId);
        $document = $this->documentResolver->lockedForEditing($draft->document_id)->resolve();
        $open = DocumentDraft::query()->ofDocument($document->id)->first();

        if ($open !== null) {
            throw DraftHeld::byOther($open->holderLabel);
        }

        $opened = yield new OpenDocumentCommand($document->id, $command->expectedRevision);
        $target = new DraftTarget($document->id, $opened->token, $opened->version);

        return yield new WriteDraftTextCommand($target, $draft->workingText);
    }
}
