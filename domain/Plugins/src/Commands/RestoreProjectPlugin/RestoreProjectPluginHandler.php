<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RestoreProjectPlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\ForgetRetiredReleases;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OvertakenProposals;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\WorkingFolderReader;
use Generator;

/**
 * Restores the project's earlier release when an owner asks and the folder it works in is still the project's own.
 */
#[Handles(RestoreProjectPluginCommand::class)]
final readonly class RestoreProjectPluginHandler extends CommandHandler
{
    public function __construct(
        private WorkingFolderReader $workingFolders,
        private OvertakenProposals $proposals,
    ) {}

    /**
     * @param  RestoreProjectPluginCommand  $command
     * @param  Plugin  $plugin
     * @param  ProjectPlugin  $projectPlugin
     * @param  Actor  $actor
     * @return Generator<int, ForgetRetiredReleases|UndockProposal, mixed, ProjectPlugin>
     */
    public function handle(
        RestoreProjectPluginCommand $command,
        Plugin $plugin,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        $this->workingFolders->requireFolderOfProject($projectPlugin->workingFolder());

        $plugin->restoreProject($projectPlugin, $command->data);

        foreach ($this->proposals->close($projectPlugin) as $undock) {
            yield $undock;
        }

        yield new ForgetRetiredReleases($command->pluginId);

        return $projectPlugin;
    }
}
