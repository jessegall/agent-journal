<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FillProjectFolders;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Sets the folders the plugin found, unless somebody set them before.
 */
#[Handles(FillProjectFoldersCommand::class)]
final readonly class FillProjectFoldersHandler extends CommandHandler
{
    public function handle(FillProjectFoldersCommand $command, ProjectPlugin $projectPlugin): ProjectPlugin
    {
        $projectPlugin->fillFolders(new ProjectFolders($command->checked, $command->leftOut));

        return $projectPlugin;
    }
}
