<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Throwable;

/**
 * Queues an owner's check of a plugin on a project it is on for, under the current grant, its checkout checked again;
 * a run whose job the queue refuses ends as failed.
 */
final readonly class CheckStarter
{
    public function __construct(private ProjectsApi $projects) {}

    /**
     * The new run of the plugin's check on the project.
     */
    public function start(Plugin $plugin, string $projectId, Actor $actor): PluginCheckRun
    {
        OwnerOnly::assert($actor);

        $choice = $plugin->projectPlugins()
            ->where('project_id', $projectId)
            ->where('state', ProjectPluginState::On)
            ->first() ?? throw PluginRefused::notApproved($plugin->key);

        if ($this->projects->findMany(
            ProjectFilters::holdingCheckout($choice->checkout_id)->only($choice->project_id),
        )->isEmpty()) {
            throw PluginRefused::checkoutElsewhere();
        }

        $run = PluginCheckRun::queuedFor($choice, $actor->actorId());

        try {
            dispatch(new RunPluginCheck($plugin->id, $run->id));
        } catch (Throwable) {
            $run->failQueued('enqueue-failed');
        }

        return $run->fresh() ?? $run;
    }
}
