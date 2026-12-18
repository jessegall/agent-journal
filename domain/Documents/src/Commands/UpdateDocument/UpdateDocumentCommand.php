<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\UpdateDocument;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Data\UpdateDocumentData;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;

/**
 * Changes a document.
 *
 * @extends DocumentCommand<DocumentResource>
 */
final readonly class UpdateDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
        public UpdateDocumentData $data,
    ) {}
}
