<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CopyToolkitEntry;

use App\Engine\Bus\Attributes\Target;
use Domain\Toolkits\Commands\CatalogCommand;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * Copies one revision of an entry into a new local entry.
 */
final readonly class CopyToolkitEntryCommand extends CatalogCommand
{
    public function __construct(
        #[Target(ToolkitEntry::class)]
        public string $entryId,
        public CopyToolkitEntryData $data,
    ) {}
}
