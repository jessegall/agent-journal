<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDraft;

use App\Bus\Child;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Documents\Commands\OpenDocument\OpenDocumentCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Commands\WriteDraftText\WriteDraftTextCommand;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Dtos\DraftTarget;
use Domain\Documents\Exceptions\DraftHeld;
use Domain\Documents\Models\RetainedDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\RetainedDraftResolver;
use Generator;

/**
// ----------[ Scopes ]----------

#[Scoped(RetainedDraft::class, new PredicateScope('forRecovery'))]

/**
 * Opens the document at the checked revision while no one holds it, then writes the retained text in one edit.
 */
final readonly class RecoverDraftHandler extends DocumentCommandHandler
{
    /**
     * @param  RetainedDraftResolver<RetainedDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private RetainedDraftResolver $draft,

    ) {}

    /**
     * @return Generator<int, OpenDocumentCommand|WriteDraftTextCommand, mixed, DraftReference>
     */
    public function handle(RecoverDraftCommand $command): Generator
    {
        $draft = $this->draft->resolve();
        $document = DocumentResolver::one($draft->document_id)->locked()->resolve();

        $open = $document->open_draft;

        if ($open->isDefined()) {
            throw DraftHeld::byOther($open->get()->holderLabel);
        }

        $documentId = $document->id;

        $opened = yield from Child::result(new OpenDocumentCommand($documentId, $command->expectedRevision));

        $target = new DraftTarget($documentId, $opened->token, $opened->version);

        return yield from Child::result(new WriteDraftTextCommand($target, $draft->workingText));
    }
}
