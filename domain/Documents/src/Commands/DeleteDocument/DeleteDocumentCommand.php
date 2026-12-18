<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Engine\Bus\Attributes\Target;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Models\Document;

/**
 * Deletes a document.
 *
 * @extends DocumentCommand<null>
 */
final readonly class DeleteDocumentCommand extends DocumentCommand
{
    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
    ) {}
}
