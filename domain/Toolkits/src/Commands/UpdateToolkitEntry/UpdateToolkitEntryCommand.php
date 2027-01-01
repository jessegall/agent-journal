<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitEntry;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Saves the next revision of a local entry.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
#[PageCommand]
#[Policy(ToolkitEntry::class, Authorize::Update)]
final readonly class UpdateToolkitEntryCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public UpdateToolkitEntryData $data,
    ) {}
}
