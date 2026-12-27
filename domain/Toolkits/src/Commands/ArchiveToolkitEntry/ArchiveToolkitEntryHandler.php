<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ArchiveToolkitEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(ArchiveToolkitEntryCommand::class)]
final readonly class ArchiveToolkitEntryHandler extends CommandHandler
{
    public function __construct(private EntryReviewer $reviewer) {}

    /**
     * Archives the entry after checking what still uses it.
     */
    public function handle(ToolkitEntry $entry, ToolkitVersionData $data): ToolkitEntry
    {
        $entry->archive($this->reviewer->archive($entry->asResource(), $data));

        return $entry;
    }
}
