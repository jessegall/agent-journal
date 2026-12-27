<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CopyToolkitEntry;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CopyToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(CopyToolkitEntryCommand::class)]
final readonly class CopyToolkitEntryHandler extends CommandHandler
{
    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Creates the copy of the revision, the newest when none is given, from its review.
     */
    public function handle(Actor $actor, ToolkitEntry $entry, CopyToolkitEntryData $data): ToolkitEntry
    {
        $copy = $this->drafter->copyOf($entry->asResource(), $data);
        $source = $entry->frozenRevision($copy->revision);

        return ToolkitEntry::create($actor, $this->reviewer->copy($source, $copy));
    }
}
