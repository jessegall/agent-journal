<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\SwitchPluginOn;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;

/**
 * Switches the plugin on when an owner asks and the checkout is the project's own.
 */
#[Handles(SwitchPluginOnCommand::class)]
final readonly class SwitchPluginOnHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

    public function handle(
        SwitchPluginOnCommand $command,
        Plugin $plugin,
        PluginRelease $release,
        Actor $actor,
    ): ProjectPlugin {
        OwnerOnly::assert($actor);

        if ($this->projects->findMany(
            ProjectFilters::holdingCheckout($command->checkoutId)->only($command->projectId),
        )->isEmpty()) {
            throw PluginRefused::checkoutElsewhere();
        }

        return $plugin->switchOnFor($release, $command->projectId, $command->checkoutId, $command->seenRevision);
    }
}
