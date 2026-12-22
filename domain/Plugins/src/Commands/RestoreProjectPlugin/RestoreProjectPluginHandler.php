<?php

declare(strict_types=1);

namespace Domain\Plugins\Commands\RestoreProjectPlugin;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\ForgetRetiredReleases;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Generator;

/**
 * Restores the project's earlier release when an owner asks and its checkout is still the project's own.
 */
#[Handles(RestoreProjectPluginCommand::class)]
final readonly class RestoreProjectPluginHandler extends CommandHandler
{
    public function __construct(private ProjectsApi $projects) {}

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

        $holders = ProjectFilters::holdingCheckout($projectPlugin->checkout_id)->only($projectPlugin->project_id);

        if ($this->projects->findMany($holders)->isEmpty()) {
            throw PluginRefused::checkoutElsewhere();
        }

        $plugin->restoreProject($projectPlugin, $command->data);

        yield new ForgetRetiredReleases($plugin->id);

        return $projectPlugin;
    }
}
