<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RecoverDocument;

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

final readonly class RecoverDocumentHandler extends DocumentCommandHandler
{
    use ClosesDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision'), Scoped(new DocumentReferenceScope('documentNumber'))]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,
        private CurrentSession $currentSession,

    ) {}

    public function handle(RecoverDocumentCommand $command): CloseResult
    {

        return $this->recoverDraft($this->document->resolve(), $command->draft, $command->actor(), $command->reason);
    }
}
