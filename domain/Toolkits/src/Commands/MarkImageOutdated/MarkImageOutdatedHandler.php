<?php

declare(strict_types=1);

namespace Domain\Toolkits\Commands\MarkImageOutdated;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Toolkits\Models\ToolkitImage;

#[Handles(MarkImageOutdatedCommand::class)]
final readonly class MarkImageOutdatedHandler extends CommandHandler
{
    /**
     * Turns a ready image to failed on its own last good build.
     */
    public function handle(MarkImageOutdatedCommand $command, ToolkitImage $image): ToolkitImage
    {
        $image->markOutdated();

        return $image;
    }
}
