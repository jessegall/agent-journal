<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\CheckPluginUpdate;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\CheckPluginUpdate;
use Domain\Plugins\Models\Plugin;
use Generator;

/**
 * Records a pending update check and schedules its work after the commit.
 */
#[Handles(CheckPluginUpdateCommand::class)]
final readonly class CheckPluginUpdateHandler extends CommandHandler
{
    /**
     * Queues the check only for an owner and only if the plugin has a source that can offer updates.
     *
     * @param  CheckPluginUpdateCommand  $command
     * @param  Plugin  $plugin
     * @param  Actor  $actor
     * @return Generator<int, CheckPluginUpdate>
     */
    public function handle(CheckPluginUpdateCommand $command, Plugin $plugin, Actor $actor): Generator
    {
        foreach ($plugin->beginUpdateCheck($actor) as $key) {
            yield new CheckPluginUpdate($command->pluginId, $key, $actor->actorId());
        }
    }
}
