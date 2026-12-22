<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateCustomTool;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Catalog\ToolkitDrafter;
use Domain\Toolkits\Data\CreateCustomToolData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(CreateCustomToolCommand::class)]
final readonly class CreateCustomToolHandler extends CommandHandler
{
    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Saves the step of the lines first, then the tool on it, then the toolkit of the tool, which it gives back.
     */
    public function handle(CreateCustomToolData $data): ToolkitEntry
    {
        $saved = [];

        foreach ($this->drafter->entriesOfCustomTool($data) as $entry) {
            $saved[] = ToolkitEntry::create($this->reviewer->written($entry));
        }

        return end($saved);
    }
}
