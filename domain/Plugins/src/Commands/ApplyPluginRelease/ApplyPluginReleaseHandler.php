<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ApplyPluginRelease;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Resources\ProjectPluginResource;

#[Handles(ApplyPluginReleaseCommand::class)]
final readonly class ApplyPluginReleaseHandler extends CommandHandler
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Approves the exact copy when it still waits for that, and moves the project to it.
     */
    public function handle(
        ApplyPluginReleaseCommand $command,
        ProjectPlugin $projectPlugin,
        PluginRelease $release,
    ): ProjectPluginResource {
        if ($release->isStaged()) {
            $approval = new ApprovePluginReleaseCommand(
                $command->pluginId,
                $release->id,
                $command->data->reviewedDigest,
            );

            $this->commands->dispatch($approval);
        }

        return $this->commands->dispatch(
            new UpdateProjectPluginCommand($command->pluginId, $projectPlugin->id, $release->id, $command->data),
        );
    }
}
