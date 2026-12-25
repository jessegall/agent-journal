<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CopyToolkitEntry;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Copies one revision of an entry into a new local entry.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
final readonly class CopyToolkitEntryCommand extends CatalogueCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public CopyToolkitEntryData $data,
    ) {}
}
