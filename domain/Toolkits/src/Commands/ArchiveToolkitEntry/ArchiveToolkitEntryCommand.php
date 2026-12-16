<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArchiveToolkitEntry;

use App\Engine\Bus\Attributes\Target;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Archives a local entry nothing uses any more.
 */
final readonly class ArchiveToolkitEntryCommand extends CatalogueCommand
{
    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public ToolkitVersionData $data,
    ) {}
}
