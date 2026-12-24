<?php

declare(strict_types=1);

namespace Domain\Documents\Commands\DraftDocument;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Documents\Commands\DocumentCommand;
use Domain\Documents\Resources\DocumentResource;

/**
 * Gives the actor an empty document to write in, which nobody else sees until it is published.
 *
 * @extends DocumentCommand<DocumentResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::Record)]
final readonly class DraftDocumentCommand extends DocumentCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
