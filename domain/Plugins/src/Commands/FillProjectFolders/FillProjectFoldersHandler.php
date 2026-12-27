<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\FillProjectFolders;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Models\ProjectPlugin;

/**
 * Sets the folders the plugin found, unless somebody set them before.
 */
#[Handles(FillProjectFoldersCommand::class)]
final readonly class FillProjectFoldersHandler extends CommandHandler
{
    /**
     * Sets the folders the plugin found: over those there are when a user had it look, and otherwise only where nobody set
     * any.
     */
    public function handle(FillProjectFoldersCommand $command, ProjectPlugin $projectPlugin): ProjectPlugin
    {
        $found = new ProjectFolders($command->checked, $command->leftOut);

        if ($command->trigger->is(CheckTrigger::Manual)) {
            $projectPlugin->replaceFolders($found);
        } else {
            $projectPlugin->fillFolders($found);
        }

        return $projectPlugin;
    }
}
