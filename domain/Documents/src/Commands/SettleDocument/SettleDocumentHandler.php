<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\SettleDocument;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\AddRecordSettlement\AddRecordSettlementCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Exceptions\SettlementRefused;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RecordChangeGuard;
use Generator;
use PhpOption\Option;

#[Atomic]

final readonly class SettleDocumentHandler extends DocumentCommandHandler
{
    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'lastSettlement')]
        #[Scoped(DocumentResolver::NUMBERED_IN_JOURNAL, 'documentNumber')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RecordChangeGuard $changes,

    ) {}

    /**
     * @return Generator<int, AddRecordSettlementCommand, mixed, void>
     */
    public function handle(SettleDocumentCommand $command): Generator
    {
        $document = $this->document->resolve();

        $expectedRevision = $command->expectedRevision;

        $this->assertDocumentRevision($document, $expectedRevision);

        if ($document->isBeingEdited()) {
            throw SettlementRefused::beingEdited($document->number);
        }

        $this->changes->requireChangeOf($document);

        $reason = trim($command->reason);

        if ($document->settle($reason, Option::fromValue($document->lastSettlement))) {
            yield new AddRecordSettlementCommand(
                parentType: Document::linkType(),
                parentId: $document->id,
                reason: $reason,
                revisionNumber: $expectedRevision,
            );
        }
    }
}
