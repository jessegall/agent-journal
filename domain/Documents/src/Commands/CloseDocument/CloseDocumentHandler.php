<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDocument;

use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\CloseDraft\CloseDraftCommand;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Enums\CloseCause;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\RequestEditor;
use Generator;

#[Atomic]
final readonly class CloseDocumentHandler extends DocumentCommandHandler
{
    use ClosesDrafts;
    use InteractsWithBus;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,

    ) {}

    /**
     * @return Generator<int, CloseDraftCommand, mixed, CloseResult>
     */
    public function handle(CloseDocumentCommand $command): Generator
    {
        $document = $this->document->resolve();

        $closing = $this->closeOwnedDraft($document, $command->draft);

        if ($this->isClosed($closing)) {
            return $closing;
        }

        $close = new CloseDraftCommand($document->id, $closing->id, CloseCause::Author);

        return yield from $this->childResult($close);
    }
}
