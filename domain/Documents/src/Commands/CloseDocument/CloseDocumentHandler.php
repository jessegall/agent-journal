<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDocument;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\DraftCloser;

final readonly class CloseDocumentHandler extends DocumentCommandHandler
{
    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private DraftCloser $drafts,

    ) {}

    public function handle(CloseDocumentCommand $command): CloseResult
    {
        return $this->drafts->closeOwned($this->document->resolve(), $command->draft);
    }
}
