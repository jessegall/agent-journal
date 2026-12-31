<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\ForgetRetiredReleases;
use Domain\Plugins\Jobs\UndockProposal;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OvertakenProposals;
use Domain\Plugins\Support\PluginUpdateAccess;
use Generator;

/**
 * Moves the project to the reviewed release when the actor may update it.
 */
#[Handles(UpdateProjectPluginCommand::class)]
final readonly class UpdateProjectPluginHandler extends CommandHandler
{
    public function __construct(
        private PluginUpdateAccess $access,
        private OvertakenProposals $proposals,
    ) {}

    /**
     * @param  UpdateProjectPluginCommand  $command
     * @param  Plugin  $plugin
     * @param  ProjectPlugin  $projectPlugin
     * @param  PluginRelease  $release
     * @param  Actor  $actor
     * @return Generator<int, ForgetRetiredReleases|UndockProposal, mixed, ProjectPlugin>
     */
    public function handle(
        UpdateProjectPluginCommand $command,
        Plugin $plugin,
        ProjectPlugin $projectPlugin,
        PluginRelease $release,
        Actor $actor,
    ): Generator {
        $this->access->assertMayApply($actor, $projectPlugin, $release);

        $plugin->updateProject($projectPlugin, $release, $command->data);

        foreach ($this->proposals->close($projectPlugin) as $undock) {
            yield $undock;
        }

        yield new ForgetRetiredReleases($command->pluginId);

        return $projectPlugin;
    }
}
