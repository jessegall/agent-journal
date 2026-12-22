<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginSettings;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginUpdateAccess;

/**
 * Sets the project's settings of its plugin when the actor may manage it.
 */
#[Handles(UpdateProjectPluginSettingsCommand::class)]
final readonly class UpdateProjectPluginSettingsHandler extends CommandHandler
{
    public function __construct(private PluginUpdateAccess $access) {}

    public function handle(
        UpdateProjectPluginSettingsCommand $command,
        Plugin $plugin,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): ProjectPlugin {
        $this->access->assertMayManage($actor, $projectPlugin);

        $projectPlugin->changeSettings($command->data);

        return $projectPlugin;
    }
}
