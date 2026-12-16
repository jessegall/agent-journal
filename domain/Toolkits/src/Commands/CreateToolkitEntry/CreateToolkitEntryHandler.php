<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\CreateToolkitEntry;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalog\EntryReviewer;
use Domain\Toolkits\Data\CreateToolkitEntryData;
use Domain\Toolkits\Models\ToolkitEntry;

#[Handles(CreateToolkitEntryCommand::class)]
final readonly class CreateToolkitEntryHandler extends CommandHandler
{
    public function __construct(private EntryReviewer $reviewer) {}

    /**
     * Creates the entry from its review.
     */
    public function handle(CreateToolkitEntryData $data): ToolkitEntry
    {
        return ToolkitEntry::create($this->reviewer->creation($data));
    }
}
