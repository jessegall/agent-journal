<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\ChangeProjectPluginSettings;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginUpdateAccess;

/**
 * Sets the project's settings of its plugin when the actor may manage it.
 */
#[Handles(ChangeProjectPluginSettingsCommand::class)]
final readonly class ChangeProjectPluginSettingsHandler extends CommandHandler
{
    public function __construct(private PluginUpdateAccess $access) {}

    public function handle(
        ChangeProjectPluginSettingsCommand $command,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): ProjectPlugin {
        $this->access->assertMayManage($actor, $projectPlugin);

        $projectPlugin->changeSettings($command->data);

        return $projectPlugin;
    }
}
