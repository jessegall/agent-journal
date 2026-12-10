<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDocument;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\CloseDraft\CloseDraftCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RequestEditor;
use Generator;

/**
 * @deprecated
 */
#[Atomic]
final readonly class RecoverDocumentHandler extends DocumentCommandHandler
{
    use ClosesDrafts;
    use InteractsWithBus;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,

    ) {}

    /**
     * @return Generator<int, CloseDraftCommand, mixed, CloseResult>
     */
    public function handle(RecoverDocumentCommand $command): Generator
    {
        $document = $this->document->withReference(RecordReference::idOrNumber($command->documentNumber()))->resolve();

        $closing = $this->recoverDraft($document, $command->draft);

        if ($this->isClosed($closing)) {
            return $closing;
        }

        $recovery = new CloseDraftCommand(
            $document->id,
            $closing->id,
            CloseCause::Recovery,
            $command->actor(),
            $command->reason,
        );

        return yield from $this->childResult($recovery);
    }
}
