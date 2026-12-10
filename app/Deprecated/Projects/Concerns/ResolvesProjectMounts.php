<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Concerns;

use App\Agents\Models\AgentSession;
use App\Deprecated\Projects\Dtos\ProjectMountConfiguration;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Sessions\Models\SessionProject;

/**
 * The mounts a start of a session's container gets, the project it starts in first: every project the session works
 * in, from its verified export, the folder itself or the agent's worktree of it, which PrepareSessionWorkspaces made;
 * none for a session in scratch. The class using it takes a ProjectExportCatalogue named exports.
 *
 * @deprecated
 */
trait ResolvesProjectMounts
{
    /**
     * @return list<ProjectMountConfiguration>
     *
     * @throws ProjectFolderRefused naming a project whose folder is not ready, or whose worktree is not made yet
     */
    private function projectMountsOf(AgentSession $session): array
    {
        $mounts = [];

        foreach ($session->projects->values() as $record) {
            $mounts[] = $this->projectMountOf($session, $record);
        }

        return $mounts;
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready or the worktree is not made
     */
    private function projectMountOf(AgentSession $session, SessionProject $record): ProjectMountConfiguration
    {
        $project = ProjectResolver::one($record->project_id)->resolve();
        $refusal = ProjectFolderRefused::notReady($record->project_id);
        $folder = $project->ready_folder->getOrThrow($refusal);
        $mounts = $this->folderMountsOf($record, $folder, $project->container_folder);

        if ($record->mode !== WorkspaceMode::Worktree) {
            return $mounts;
        }

        $agent = AgentResolver::one($session->agent_id)->resolve();
        $tree = $agent->worktreeIn($record->project_id)->getOrThrow($refusal);
        $tree->assertReady();

        return $mounts->inCheckout($tree->relative_path);
    }

    /**
     * The project's mounts from its verified export, writable only while the folder passed the write check.
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     */
    private function folderMountsOf(
        SessionProject $record,
        ProjectFolder $folder,
        string $containerFolder,
    ): ProjectMountConfiguration {
        $missing = ProjectFolderRefused::unknownExport($folder->export_id);
        $export = $this->exports->find($folder->export_id)->getOrThrow($missing);

        return new ProjectMountConfiguration(
            $record->project_id,
            $export,
            $containerFolder,
            $folder->allows_direct_write,
            folderGeneration: $folder->generation,
        );
    }
}
