<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitEntry;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Creates a local entry of the catalogue.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::NewRecord)]
final readonly class CreateToolkitEntryCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateToolkitEntryData $data,
    ) {}
}
