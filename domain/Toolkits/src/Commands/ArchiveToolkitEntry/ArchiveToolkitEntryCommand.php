<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArchiveToolkitEntry;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Toolkits\Commands\CatalogueCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitEntryResource;

/**
 * Archives a local entry nothing uses any more.
 *
 * @extends CatalogueCommand<ToolkitEntryResource>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(ToolkitEntry::class, Authorize::Delete)]
final readonly class ArchiveToolkitEntryCommand extends CatalogueCommand
{
    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public ToolkitVersionData $data,
    ) {}
}
