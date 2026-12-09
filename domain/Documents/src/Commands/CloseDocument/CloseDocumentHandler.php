<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CloseDocument;

use App\Sessions\Contracts\CurrentSession;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\ClosesDrafts;
use Domain\Documents\Data\CloseResult;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\RequestEditor;

final readonly class CloseDocumentHandler extends DocumentCommandHandler
{
    use ClosesDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private CurrentSession $currentSession,

    ) {}

    public function handle(CloseDocumentCommand $command): CloseResult
    {
        return $this->closeOwnedDraft($this->document->resolve(), $command->draft);
    }
}
