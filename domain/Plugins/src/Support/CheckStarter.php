<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Throwable;

/**
 * Queues an owner's check of a plugin on a project it is on for, under the current grant, the folder it works in
 * checked again; a run whose job the queue refuses ends as failed.
 */
final readonly class CheckStarter
{
    public function __construct(private WorkingFolderReader $workingFolders) {}

    /**
     * The new run of the plugin's check on the changes or the whole project.
     */
    public function start(string $pluginId, string $projectId, Actor $actor, RunReach $reach): PluginCheckRun
    {
        OwnerOnly::assert($actor);

        $plugin = Plugin::query()->findOrFail($pluginId);

        $choice = $plugin->projectPlugins()
            ->where('project_id', $projectId)
            ->where('state', ProjectPluginState::On)
            ->first() ?? throw PluginRefused::notApproved($plugin->key);

        $this->workingFolders->requireFolderOfProject($choice->workingFolder());

        $run = PluginCheckRun::createFor($choice, $actor->actorId(), $reach);

        try {
            dispatch(new RunPluginCheck($plugin->id, $run->id));
        } catch (Throwable) {
            $run->failQueued('enqueue-failed');
        }

        return $run->fresh() ?? $run;
    }
}
