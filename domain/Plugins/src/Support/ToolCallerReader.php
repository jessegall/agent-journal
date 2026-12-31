<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolCaller;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Projects\Contracts\WorkingProjectReader;

/**
 * Reads what a tool of a plugin is told of the agent that called it.
 */
final readonly class ToolCallerReader
{
    public function __construct(
        private CurrentActor $current,
        private Contracts\WorkingFolderReader $folders,
        private DriverRunStore $runs,
        private WorkingProjectReader $working,
    ) {}

    /**
     * The agent that calls, as the tool is told of it; none when nobody acts. Refused for a tool that reads the copy of
     * an agent whose copy is not on the server.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  list<Mount>  $copy  the agent's copy as a machine sent it; empty to look for it on the server
     * @return Option<PluginToolCaller>
     */
    public function callerOf(ProjectPlugin $plugin, PluginToolDescription $tool, array $copy = []): Option
    {
        return $this->current->acting()->map($this->callerFrom(?, $plugin, $tool, $copy));
    }

    /**
     * Whether the tool reads a copy of the calling agent that is not on the server.
     */
    public function isCopyElsewhere(PluginToolDescription $tool): bool
    {
        return $tool->takes(PluginToolDescription::COPY) && $this->current->acting()
            ->flatMap($this->folders->readableFolderOf(...))
            ->isEmpty();
    }

    /**
     * The agents whose run in the project has not ended.
     *
     * @param  string  $projectId
     * @return list<string>
     */
    private function actorIdsAtWorkIn(string $projectId): array
    {
        $open = $this->runs->findMany(DriverRunFilters::all()->open());
        $actorIds = $open->map(static fn (DriverRunContract $run): string => $run->actorId)->unique()->values()->all();

        return array_keys($this->working->projectsOf($actorIds), $projectId, true);
    }

    /**
     * The mounts of the agent's copy, read only; empty for a tool that reads none.
     *
     * @param  Actor  $actor
     * @param  PluginToolDescription  $tool
     * @return list<Mount>
     */
    private function copyMountsOf(Actor $actor, PluginToolDescription $tool): array
    {
        if (! $tool->takes(PluginToolDescription::COPY)) {
            return [];
        }

        return $this->folders->readableFolderOf($actor)
            ->map(static fn (WorkingFolder $folder): array => $folder->readOnlyMountsAt(
                PluginToolContainer::COPY_FOLDER,
            ))
            ->getOrThrow(PluginRefused::copyElsewhere());
    }

    /**
     * The volume of the plugin in the project; none for a tool that takes no folder.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @return Option<MountSource>
     */
    private function dataOf(ProjectPlugin $plugin, PluginToolDescription $tool): Option
    {
        if (! self::takesData($tool)) {
            return new None();
        }

        return new Some(PluginDataVolume::of($plugin->project_id, $plugin->root->key));
    }

    /**
     * What the scans remember of the project; none for a tool that takes no folder or a plugin that scans nothing.
     *
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @return Option<MountSource>
     */
    private function memoryOf(ProjectPlugin $plugin, PluginToolDescription $tool): Option
    {
        if (! self::usesMemory($tool) || PluginManifest::of($plugin->release->manifest)->checker->isEmpty()) {
            return new None();
        }

        return new Some(PluginMemoryVolume::of($plugin->project_id));
    }

    /**
     * Whether the tool may run the scanner itself: one that takes the plugin's folder, or reads a copy of the project.
     */
    private static function usesMemory(PluginToolDescription $tool): bool
    {
        return self::takesData($tool) || $tool->takes(PluginToolDescription::COPY);
    }

    /**
     * Whether the tool reads or writes in the plugin's folder.
     */
    private static function takesData(PluginToolDescription $tool): bool
    {
        return $tool->takes(PluginToolDescription::DATA) || $tool->takes(PluginToolDescription::REPORT);
    }

    /**
     * The actor as the tool is told of it.
     *
     * @param  Actor  $actor
     * @param  ProjectPlugin  $plugin
     * @param  PluginToolDescription  $tool
     * @param  list<Mount>  $copy
     * @return PluginToolCaller
     */
    private function callerFrom(
        Actor $actor,
        ProjectPlugin $plugin,
        PluginToolDescription $tool,
        array $copy,
    ): PluginToolCaller {
        return new PluginToolCaller(
            $actor->actorId(),
            $plugin->project_id,
            $this->actorIdsAtWorkIn($plugin->project_id),
            $this->mountsFor($copy, $actor, $tool),
            $this->dataOf($plugin, $tool),
            $this->memoryOf($plugin, $tool),
        );
    }

    /**
     * The mounts of the copy: the sent one, or else the one on the server.
     *
     * @param  list<Mount>  $copy
     * @param  Actor  $actor
     * @param  PluginToolDescription  $tool
     * @return list<Mount>
     */
    private function mountsFor(array $copy, Actor $actor, PluginToolDescription $tool): array
    {
        if ($copy !== []) {
            return $copy;
        }

        return $this->copyMountsOf($actor, $tool);
    }
}
