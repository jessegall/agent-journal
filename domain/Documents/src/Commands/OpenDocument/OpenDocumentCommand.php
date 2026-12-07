<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\OpenDocument;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Documents\Data\DraftReference;
use Domain\Documents\DocumentCommand;
use Domain\Documents\Policies\DocumentPolicy;

/**
 * Opens a draft of a document for whoever runs the command; opening it again in the same session returns the
 * same draft.
 *
 * @extends DocumentCommand<DraftReference>
 */
#[HandledBy(OpenDocumentHandler::class)]
#[Authorize(DocumentPolicy::class, AccessType::Create)]
final readonly class OpenDocumentCommand extends DocumentCommand
{
    public function __construct(
        public string $documentNumber,
        public int|null $expectedRevision = null,
    ) {}
}
