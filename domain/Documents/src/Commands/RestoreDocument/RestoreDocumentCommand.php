<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\RestoreDocument;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Models\Document;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resources\DocumentResource;

/**
 * Gives a document the text of one of its earlier revisions again.
 *
 * @extends DocumentCommand<DocumentResource>
 */
#[PageCommand(outcome: PageOutcome::Record)]
#[Policy(Document::class, Authorize::Update)]
final readonly class RestoreDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
        #[Child(DocumentRevision::class)]
        public string $revisionId,
    ) {}
}
