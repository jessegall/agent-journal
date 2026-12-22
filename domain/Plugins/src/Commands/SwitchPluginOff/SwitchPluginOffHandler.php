<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOff;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\OwnerOnly;

/**
 * Switches the plugin off for the project when an owner asks.
 */
#[Handles(SwitchPluginOffCommand::class)]
final readonly class SwitchPluginOffHandler extends CommandHandler
{
    public function handle(SwitchPluginOffCommand $command, Plugin $plugin, Actor $actor): bool
    {
        OwnerOnly::assert($actor);

        $plugin->switchOffFor($command->projectId, $command->seenRevision);

        return true;
    }
}
