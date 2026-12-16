<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitEntry;

use App\Engine\Bus\Attributes\Target;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Saves the next revision of a local entry.
 */
final readonly class UpdateToolkitEntryCommand extends CatalogueCommand
{
    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public UpdateToolkitEntryData $data,
    ) {}
}
