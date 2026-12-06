<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Models\DocumentDraft;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Domain\Documents\Support\RecordSettler;

final readonly class SettleDocumentHandler extends DocumentCommandHandler
{
    public function __construct(
        private RecordChangeGuard $changes,
        private RecordSettler $settling,
        #[Resolver]
        private DocumentResolver $documentResolver,
    ) {}

    public function handle(SettleDocumentCommand $command): void
    {
        $document = $this->documentResolver->lockedForEditing($command->documentNumber)->resolve();
        $this->assertDocumentRevision($document, $command->expectedRevision);

        if (DocumentDraft::query()->ofDocument($document->id)->exists()) {
            throw SettlementRefused::beingEdited($document->number);
        }

        $this->changes->requireChangeOf($document);

        $this->settling->settle($document, $command->dispatchedBy(), $command->reason, $command->expectedRevision);
    }
}
