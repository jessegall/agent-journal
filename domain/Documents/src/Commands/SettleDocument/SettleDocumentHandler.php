<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

// ----------[ Scopes ]----------

#[Scoped(Document::class, new PredicateScope('numberedInJournal', new Bind('documentNumber')))]

final readonly class SettleDocumentHandler extends DocumentCommandHandler
{
    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RecordChangeGuard $changes,
        private RecordSettler $settling,

    ) {}

    public function handle(SettleDocumentCommand $command): void
    {
        $document = $this->document->resolve();

        $expectedRevision = $command->expectedRevision;

        $this->assertDocumentRevision($document, $expectedRevision);

        if ($document->isBeingEdited()) {
            throw SettlementRefused::beingEdited($document->number);
        }

        $this->changes->requireChangeOf($document);
        $this->settling->settle($document, $command->actor(), $command->reason, $expectedRevision);
    }
}
