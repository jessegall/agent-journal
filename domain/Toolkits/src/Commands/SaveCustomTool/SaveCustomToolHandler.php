<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\SaveCustomTool;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Catalogue\EntryReviewer;
use Domain\Toolkits\Catalogue\ToolkitDrafter;
use Domain\Toolkits\Commands\Concerns\WritesCustomTool;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(SaveCustomToolCommand::class)]
final readonly class SaveCustomToolHandler extends CommandHandler
{
    use WritesCustomTool;

    public function __construct(private ToolkitDrafter $drafter, private EntryReviewer $reviewer) {}

    /**
     * Saves the tool to the catalogue and puts its toolkit in the image.
     */
    public function handle(Actor $actor, ToolkitImage $image, CustomToolData $data): ToolkitImage
    {
        $toolkit = $this->writeTool($actor, $data, $this->drafter, $this->reviewer);

        $image->addWrittenTool($actor, $toolkit);

        return $image;
    }
}
