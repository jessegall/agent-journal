<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentDraftResolver;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

final readonly class SettleDocumentHandler extends DocumentCommandHandler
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

        private RecordChangeGuard $changes,
        private RecordSettler $settling,

    ) {}

    public function handle(SettleDocumentCommand $command): void
    {
        $document = $this->document->forReferenceWithCurrentRevision($command->documentNumber)->resolve();
        $this->assertDocumentRevision($document, $command->expectedRevision);

        if ($this->draft->isBeingEdited($document->id)->resolve()) {
            throw SettlementRefused::beingEdited($document->number);
        }

        $this->changes->requireChangeOf($document);

        $this->settling->settle($document, $command->dispatchedBy(), $command->reason, $command->expectedRevision);
    }
}
