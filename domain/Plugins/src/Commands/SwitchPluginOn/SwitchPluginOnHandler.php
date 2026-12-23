<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOn;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\WorkingFolderReader;

/**
 * Switches the plugin on when an owner asks and the folder it works in is the project's own.
 */
#[Handles(SwitchPluginOnCommand::class)]
final readonly class SwitchPluginOnHandler extends CommandHandler
{
    public function __construct(private WorkingFolderReader $workingFolders) {}

    public function handle(
        SwitchPluginOnCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): ProjectPlugin {
        OwnerOnly::assert($actor);

        $workingFolder = new WorkingFolder($command->projectId, $command->checkoutId);

        $this->workingFolders->requireFolderOfProject($workingFolder);

        return $plugin->switchOnFor($release, $workingFolder, $command->seenRevision);
    }
}
