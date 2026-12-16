<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\ImportToolkitArchive;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\EntryReviewer;
use Domain\Toolkits\Models\ToolkitArchive;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\ToolkitDrafter;

#[Handles(ImportToolkitArchiveCommand::class)]
final readonly class ImportToolkitArchiveHandler extends CommandHandler
{
    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Saves the install step of the archive first, then a tool for each of its programs.
     */
    public function handle(Actor $actor, ToolkitArchive $archive): ToolkitArchive
    {
        $archive->finish($actor);

        foreach ($this->drafter->entriesOf($archive) as $entry) {
            ToolkitEntry::create($this->reviewer->checked($entry));
        }

        return $archive;
    }
}
