<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\WriteDraftText;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\EditsDrafts;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Resolvers\Scopes\DocumentReferenceScope;
use Domain\Documents\Support\RequestEditor;

/**
 * Saves the text as the draft's next version under the draft's holder and version checks.
 */
final readonly class WriteDraftTextHandler extends DocumentCommandHandler
{
    use EditsDrafts;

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

    public function handle(WriteDraftTextCommand $command): DraftReference
    {
        return $this->saveDraftEdit($this->document->resolve(), $command->target, fn () => $command->text);
    }
}
