<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CopyToolkitEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(CopyToolkitEntryCommand::class)]
final readonly class CopyToolkitEntryHandler extends CommandHandler
{
    public function __construct(private EntryReviewer $reviewer) {}

    /**
     * Creates the copy of the revision from its review.
     */
    public function handle(ToolkitEntry $entry, CopyToolkitEntryData $data): ToolkitEntry
    {
        $source = $entry->revisionToCopy($data->revision);

        return ToolkitEntry::create($this->reviewer->copy($source, $data));
    }
}
