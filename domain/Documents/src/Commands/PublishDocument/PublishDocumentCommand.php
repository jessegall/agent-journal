<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\PublishDocument;

use App\Engine\Bus\Attributes\Target;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;

/**
 * Publishes a draft, so everybody and every agent finds it.
 *
 * @extends DocumentCommand<DocumentResource>
 */
final readonly class PublishDocumentCommand extends DocumentCommand
{
    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
    ) {}
}
