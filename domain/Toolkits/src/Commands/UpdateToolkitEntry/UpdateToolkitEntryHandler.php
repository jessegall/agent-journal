<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\UpdateToolkitEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\UpdateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(UpdateToolkitEntryCommand::class)]
final readonly class UpdateToolkitEntryHandler extends CommandHandler
{
    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Resolves the names of what goes in the toolkit and saves its next revision from its review.
     */
    public function handle(ToolkitEntry $entry, UpdateToolkitEntryData $data): ToolkitEntry
    {
        $resource = $entry->asResource();
        $change = $this->drafter->changeOf($resource, $data);

        $entry->updateWith($this->reviewer->change($resource, $change));

        return $entry;
    }
}
