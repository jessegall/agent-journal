<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\UpdateDocument;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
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
#[PageCommand]
#[Policy(Document::class, Authorize::Update)]
final readonly class UpdateDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $documentId
     * @param  UpdateDocumentData  $data
     * @param  bool  $isNewRevision  whether the text is a revision of its own, also while the actor goes on writing
     */
    public function __construct(
        #[Target(Document::class)]
        public string $documentId,
        public UpdateDocumentData $data,
        public bool $isNewRevision = false,
    ) {}
}
