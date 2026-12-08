<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Concerns;

use App\Docker\Data\ContainerLimit;
use App\Docker\Dtos\Mount;
use App\Drivers\Contracts\ContainerDriver;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Sessions\Data\ExecutionPolicy;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\CoreSettingCatalogue;

/**
 * What every agent container of a session mounts and is limited to: the agent's home under its driver, the session's
 * temporary folder, its projects or its scratch folder, and the resources the settings allow.
 *
 * @property-read SettingsRepository $settings
 * @property-read CoreSettingCatalogue $declarations
 */
trait MountsAgentWorkspace
{
    /**
     * The agent's home folder under its driver, a volume that outlives each run, so the next run continues its
     * native session; a volume per driver is filled from that driver's own image, so a switched driver owns its home.
     */
    private function homeOf(ContainerDriver $driver, string $agentId): Mount
    {
        return new Mount("journal-agent-home-{$agentId}-{$driver->key()}", '/home/agent', false);
    }

    /**
     * The session's temporary folder, one volume shared by its turns and its work container, so a file a turn writes
     * there is found by the process it starts.
     */
    private function temporaryOf(string $sessionId): Mount
    {
        return new Mount("journal-tmp-{$sessionId}", '/tmp', false);
    }

    /**
     * Every project's mounts, or the session's scratch folder, a volume of its own, when it has no project.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     * @return list<Mount>
     */
    private function workspaceMountsOf(array $projects, string $sessionId): array
    {
        $hasNoProject = $projects === [];

        if ($hasNoProject) {
            return [new Mount("journal-scratch-{$sessionId}", ExecutionPolicy::SCRATCH_FOLDER, false)];
        }

        return array_merge(...array_map(self::mountsOfProject(...), $projects));
    }

    /**
     * Where a container starts: the first project's folder, or scratch when the session has no project.
     *
     * @param  list<ProjectMountConfiguration>  $projects
     */
    private function workingFolderOf(array $projects): string
    {
        return ($projects[0] ?? null)?->workingFolder() ?? ExecutionPolicy::SCRATCH_FOLDER;
    }

    /**
     * The processors and memory an agent container may use, as the settings allow.
     */
    private function limit(): ContainerLimit
    {
        $resources = $this->declarations->resources;

        $cpu = $this->settings->decimal($resources->agentCpu);
        $memory = $this->settings->integer($resources->agentMemory);

        return ContainerLimit::of((float) $cpu->text, $memory);
    }

    /**
     * @return list<Mount>
     */
    private static function mountsOfProject(ProjectMountConfiguration $project): array
    {
        return $project->mounts();
    }
}
