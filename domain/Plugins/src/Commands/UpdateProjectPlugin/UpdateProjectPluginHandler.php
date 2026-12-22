<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginUpdateAccess;

/**
 * Moves the project to the reviewed release when the actor may update it.
 */
#[Handles(UpdateProjectPluginCommand::class)]
final readonly class UpdateProjectPluginHandler extends CommandHandler
{
    public function __construct(private PluginUpdateAccess $access) {}

    public function handle(
        UpdateProjectPluginCommand $command,
        Plugin $plugin,
        ProjectPlugin $choice,
        PluginRelease $release,
        Actor $actor,
    ): ProjectPlugin {
        $this->access->assertMayApply($actor, $choice, $release);

        $choice->updateTo($release, $command->data);

        return $choice;
    }
}
