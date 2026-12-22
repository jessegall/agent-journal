<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RestoreProjectPlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Jobs\ForgetRetiredReleases;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\WorkingPlaceReader;
use Generator;

/**
 * Restores the project's earlier release when an owner asks and the place it works in is still the project's own.
 */
#[Handles(RestoreProjectPluginCommand::class)]
final readonly class RestoreProjectPluginHandler extends CommandHandler
{
    public function __construct(private WorkingPlaceReader $places) {}

    /**
     * @return Generator<int, ForgetRetiredReleases, mixed, ProjectPlugin>
     */
    public function handle(
        RestoreProjectPluginCommand $command,
        Plugin $plugin,
        ProjectPlugin $projectPlugin,
        Actor $actor,
    ): Generator {
        OwnerOnly::assert($actor);

        $this->places->assertOwn($projectPlugin->place());

        $plugin->restoreProject($projectPlugin, $command->data);

        yield new ForgetRetiredReleases($plugin->id);

        return $projectPlugin;
    }
}
