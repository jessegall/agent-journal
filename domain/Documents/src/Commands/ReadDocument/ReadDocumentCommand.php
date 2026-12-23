<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\ReadDocument;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Data\DocumentReadingData;
use Domain\Documents\Data\ReadDocumentData;
use Domain\Documents\Models\Document;

/**
 * Gives part of a published document and links the document to its reader.
 *
 * @extends DocumentCommand<DocumentReadingData>
 */
#[Atomic]
#[InternalCommand]
final readonly class ReadDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
        public ReadDocumentData $data,
    ) {}
}
