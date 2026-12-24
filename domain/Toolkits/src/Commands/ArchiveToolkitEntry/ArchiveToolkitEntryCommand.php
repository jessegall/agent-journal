<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArchiveToolkitEntry;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\RemovesRecord;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Archives a local entry nothing uses any more.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
#[RemovesRecord]
#[PageCommand(PageAccess::Everyone)]
final readonly class ArchiveToolkitEntryCommand extends CatalogueCommand
{
    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public ToolkitVersionData $data,
    ) {}
}
