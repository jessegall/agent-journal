<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;
use Illuminate\Container\Attributes\Scoped;

/**
 * Makes the run of a check of a plugin on a project it is on for, by an owner or by the tool an agent has of it, under the
 * current grant, the folder it works in checked again.
 */
#[Scoped]
final readonly class CheckStarter
{
    public function __construct(private WorkingFolderReader $workingFolders, private WorkingProjectReader $working) {}

    /**
     * The new run of the plugin's check on the changes or the whole project.
     */
    public function start(string $pluginId, string $projectId, Actor $actor, RunReach $reach): PluginCheckRun
    {
        return $this->runOf($this->choiceFor($pluginId, $projectId, $actor), $actor, $reach);
    }

    /**
     * The new run that checks the same as the one that ended.
     */
    public function startAgain(PluginCheckRun $ended, Actor $actor): PluginCheckRun
    {
        $choice = $this->choiceFor($ended->plugin_id, $ended->project_id, $actor);

        $this->requireScanner($choice);
        $this->workingFolders->requireFolderOfProject($choice->workingFolder());

        return $ended->createSuccessor($choice, $actor->actorId());
    }

    /**
     * The plugin as it is on for the project; refused for who does not own the journal, and while it is off there.
     */
    private function choiceFor(string $pluginId, string $projectId, Actor $actor): ProjectPlugin
    {
        OwnerOnly::assert($actor);

        $plugin = Plugin::query()->findOrFail($pluginId);

        return $plugin->projectPlugins()
            ->forProject($projectId)
            ->switchedOn()
            ->firstOr(fn () => throw PluginRefused::notApproved($plugin->key));
    }

    /**
     * The new run an agent starts by a tool of the plugin; refused outside the project the agent works in, and when the
     * plugin is off there or adds no tool that runs as a check.
     */
    public function startByTool(ProjectPlugin $plugin, Actor $actor, RunReach $reach): PluginCheckRun
    {
        $isInProject = $this->working->projectOf($actor->actorId())
            ->select($plugin->project_id)
            ->isDefined();

        if (! $isInProject || ! $plugin->isOn() || ! $plugin->hasProcessTool()) {
            throw PluginRefused::notApproved($plugin->release->version);
        }

        return $this->runOf($plugin, $actor, $reach);
    }

    /**
     * The new run of the actor on the folder the plugin works in; refused for a release that needs an update to scan.
     */
    private function runOf(ProjectPlugin $plugin, Actor $actor, RunReach $reach): PluginCheckRun
    {
        $this->requireScanner($plugin);

        $this->workingFolders->requireFolderOfProject($plugin->workingFolder());

        return PluginCheckRun::createFor($plugin, $actor->actorId(), $reach);
    }

    /**
     * Refuses a release that brings no image to scan with.
     */
    private function requireScanner(ProjectPlugin $plugin): void
    {
        if (PluginManifest::of($plugin->release->manifest)->needsUpdate()) {
            throw PluginRefused::needsUpdate($plugin->release->version, route('plugins.show', $plugin->plugin_id));
        }
    }
}
