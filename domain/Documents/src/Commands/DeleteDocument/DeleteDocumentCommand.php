<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Models\Document;

/**
 * Deletes a document.
 */
final readonly class DeleteDocumentCommand extends DocumentCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Document::class)]
        public string $documentId,
    ) {}
}
