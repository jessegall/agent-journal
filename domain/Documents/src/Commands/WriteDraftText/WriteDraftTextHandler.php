<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\WriteDraftText;

use App\Support\RecordReference;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Documents\Commands\Support\DocumentCommandHandler;
use Domain\Documents\Concerns\EditsDrafts;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\DocumentResolver;
use Domain\Documents\Support\RequestEditor;

/**
 * Saves the text as the draft's next version under the draft's holder and version checks.
 *
 * @deprecated
 */
final readonly class WriteDraftTextHandler extends DocumentCommandHandler
{
    use EditsDrafts;

    /**
     * @param  DocumentResolver<Document>  $document
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('currentRevision', 'draft')]
        private DocumentResolver $document,

        // ----------[ Dependencies ]----------

        private RequestEditor $editors,

    ) {}

    public function handle(WriteDraftTextCommand $command): DraftReference
    {
        return $this->saveDraftEdit($this->document->withReference(RecordReference::idOrNumber($command->documentNumber()))->resolve(), $command->target, fn () => $command->text);
    }
}
