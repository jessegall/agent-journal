<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitEntry;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(CreateToolkitEntryCommand::class)]
final readonly class CreateToolkitEntryHandler extends CommandHandler
{
    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Resolves the names of what goes in the toolkit and creates it from its review.
     */
    public function handle(Actor $actor, CreateToolkitEntryData $data): ToolkitEntry
    {
        $creation = $this->drafter->creationOf($data);

        return ToolkitEntry::create($actor, $this->reviewer->creation($creation));
    }
}
