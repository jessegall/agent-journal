<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveToolkitSelection;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\SaveToolkitSelectionData;
use Domain\Toolkits\Resources\ToolkitSelectionResource;

/**
 * Saves, drafts, discards or restores the kits a profile gives its agents.
 *
 * @extends CatalogueCommand<ToolkitSelectionResource>
 */
final readonly class SaveToolkitSelectionCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $profileId,
        public SaveToolkitSelectionData $data,
    ) {}
}
