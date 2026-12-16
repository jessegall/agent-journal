<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(UpdateToolkitEntryCommand::class)]
final readonly class UpdateToolkitEntryHandler extends CommandHandler
{
    public function __construct(private EntryReviewer $reviewer) {}

    /**
     * Saves the next revision of the entry from its review.
     */
    public function handle(ToolkitEntry $entry, UpdateToolkitEntryData $data): ToolkitEntry
    {
        $entry->updateWith($this->reviewer->change($entry->asResource(), $data));

        return $entry;
    }
}
