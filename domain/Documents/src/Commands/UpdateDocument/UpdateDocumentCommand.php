<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\UpdateDocument;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;

/**
 * Changes a document.
 */
final readonly class UpdateDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Document::class)]
        public string $documentId,
        public UpdateDocumentData $data,
    ) {}
}
