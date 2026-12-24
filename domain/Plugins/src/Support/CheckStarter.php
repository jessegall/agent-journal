<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Makes the run of a check of a plugin on a project it is on for, by an owner or by the tool an agent has of it, under the
 * current grant, the folder it works in checked again.
 */
final readonly class CheckStarter
{
    public function __construct(private WorkingFolderReader $workingFolders, private WorkingProjectReader $working) {}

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

        return $this->runOf($choice, $actor, $reach);
    }

    /**
     * The new run an agent starts by a tool of the plugin; refused outside the project the agent works in, and when the
     * plugin is off there or adds no tool that runs as a check.
     */
    public function startByTool(ProjectPlugin $plugin, Actor $actor, RunReach $reach): PluginCheckRun
    {
        $isInProject = $this->working->projectOf($actor->actorId())
            ->filter(static fn (ProjectContract $project): bool => $project->id === $plugin->project_id)
            ->isDefined();

        if (! $isInProject || ! $plugin->isOn() || ! $plugin->hasCheckTool()) {
            throw PluginRefused::notApproved($plugin->release->version);
        }

        return $this->runOf($plugin, $actor, $reach);
    }

    /**
     * The new run of the actor on the folder the plugin works in.
     */
    private function runOf(ProjectPlugin $plugin, Actor $actor, RunReach $reach): PluginCheckRun
    {
        $this->workingFolders->requireFolderOfProject($plugin->workingFolder());

        return PluginCheckRun::createFor($plugin, $actor->actorId(), $reach);
    }
}
