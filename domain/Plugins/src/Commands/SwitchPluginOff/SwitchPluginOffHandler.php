<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOff;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Plugins\Jobs\EndEachFinishedReview;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\OwnerOnly;
use Generator;

/**
 * Switches the plugin off for the project when an owner asks.
 */
#[Handles(SwitchPluginOffCommand::class)]
final readonly class SwitchPluginOffHandler extends CommandHandler
{
    /**
     * Switches it off and ends the reviews that go on.
     *
     * @param  SwitchPluginOffCommand  $command
     * @param  Plugin  $plugin
     * @param  Actor  $actor
     * @return Generator<int, EndEachFinishedReview, mixed, bool>
     */
    public function handle(SwitchPluginOffCommand $command, Plugin $plugin, Actor $actor): Generator
    {
        OwnerOnly::assert($actor);

        $plugin->switchOffFor($command->projectId, $command->seenRevision);

        yield new EndEachFinishedReview(new Some($command->pluginId), new Some($command->projectId));

        return true;
    }
}
