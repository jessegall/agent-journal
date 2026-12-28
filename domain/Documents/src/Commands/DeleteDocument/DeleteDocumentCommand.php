<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DeleteDocument;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\DeletesWork;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Models\Document;

/**
 * Deletes a document.
 *
 * @extends DocumentCommand<null>
 */
#[DeletesWork(Document::class)]
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Document::class, Authorize::Delete)]
final readonly class DeleteDocumentCommand extends DocumentCommand
{
    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
    ) {}
}
