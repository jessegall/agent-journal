<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveToolkitSelection;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogCommand;
use Domain\Toolkits\Data\SaveToolkitSelectionData;

/**
 * Saves, drafts, discards or restores the kits a profile gives its agents.
 */
final readonly class SaveToolkitSelectionCommand extends CatalogCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $profileId,
        public SaveToolkitSelectionData $data,
    ) {}
}
