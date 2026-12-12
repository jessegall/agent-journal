<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\CreateDocument;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Data\CreateDocumentData;

/**
 * Creates a document with the next document number.
 */
final readonly class CreateDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateDocumentData $data,
    ) {}
}
