<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\UpdateProjectPluginAccess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Sets who may update the project's plugin when an owner of the journal asks.
 */
#[Handles(UpdateProjectPluginAccessCommand::class)]
final readonly class UpdateProjectPluginAccessHandler extends CommandHandler
{
    public function handle(
        UpdateProjectPluginAccessCommand $command,
        Plugin $plugin,
        ProjectPlugin $choice,
        Actor $actor,
    ): ProjectPlugin {
        OwnerOnly::assert($actor);

        $choice->changeAccess($command->data);

        return $choice;
    }
}
