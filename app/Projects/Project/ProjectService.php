<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Routines\RoutineWriter;
use App\Projects\Data\GitObservationReceiptData;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderReceiptMissing;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\Routines\ProjectCommandService;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The mounts a session's container starts with: each project it works in from its verified export, writable when its
 * folder passed the write check, in the agent's worktree when the session works in one.
 */
final readonly class ProjectService
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionProjectResolver $project,

        #[Resolver]
        private ProjectFolderResolver $folder,

        #[Resolver]
        private ProjectResolver $projectResolver,

        // ----------[ Dependencies ]----------

        private ProjectExportCatalogue $exports,
        private ProjectWorktreeService $worktrees,
        private ProjectCommandService $commands,
        private RoutineWriter $writer,

    ) {}

    /**
     * The mounts a start of the session's container gets, the project it starts in first: every project the session
     * works in, from its verified export, the folder itself or the agent's worktree of it (made by the manager when it
     * is not ready yet); none for a session in scratch.
     *
     * @return list<ProjectMountConfiguration>
     *
     * @throws ProjectFolderRefused naming a project whose folder is not ready, or whose worktree cannot be made
     */
    public function mountsOf(AgentSession $session): array
    {
        $records = array_values($this->project->forSession($session->id)->many()->resolve()->all());

        return array_map(fn (SessionProject $record) => $this->mountsOfRecord($session, $record), $records);
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready, its repository cannot be read or its worktree made
     */
    private function mountsOfRecord(AgentSession $session, SessionProject $record): ProjectMountConfiguration
    {
        $refusal = ProjectFolderRefused::notReady($record->project_id);
        $folder = $this->folder->readyForProject($record->project_id)->resolveOrThrow($refusal);

        // The start is recorded from the folder first, so a checkout is made at that commit even when the folder moved
        // on since.
        $started = $this->recordGitStartOf($record, $folder);
        $mounts = $this->folderMountsOf($started, $folder);

        if ($started->mode !== WorkspaceMode::Worktree) {
            return $mounts;
        }

        $startCommit = $started->start_commit ?? throw ProjectFolderRefused::noStartCommit($record->project_id);
        $tree = $this->worktrees->checkoutFor($folder, $session->agent_id, $startCommit);
        $tree->assertReady();

        return $mounts->inCheckout($tree->relative_path);
    }

    /**
     * Records, at the session's first run in the project, the Git commit and branch of its folder; an unreadable
     * repository refuses the start, and a project whose start is recorded keeps it.
     *
     * @throws ProjectFolderRefused when the repository cannot be read
     */
    private function recordGitStartOf(SessionProject $record, ProjectFolder $folder): SessionProject
    {
        if ($record->hasRecordedGitStart()) {
            return $record;
        }

        $observed = $this->observe($record, $folder);

        return $this->writer->write(fn () => $this->saveGitStart($record, $folder, $observed));
    }

    private function observe(SessionProject $record, ProjectFolder $folder): GitObservationReceiptData
    {
        try {
            return $this->commands->observeGit($folder, $record->id);
        } catch (ProjectFolderReceiptMissing $failure) {
            throw ProjectFolderRefused::gitUnreadable('git_observation_unavailable', $failure);
        }
    }

    private function saveGitStart(
        SessionProject $record,
        ProjectFolder $folder,
        GitObservationReceiptData $observed,
    ): SessionProject {
        $winner = SessionProjectResolver::locking()->one($record->id)->resolve();

        if ($winner->hasRecordedGitStart()) {
            return $winner;
        }

        if ($winner->folder_id !== $folder->id) {
            throw ProjectFolderRefused::notReady($record->project_id);
        }

        if ($observed->diagnostic !== null) {
            throw ProjectFolderRefused::gitUnreadable($observed->diagnostic);
        }

        $winner->recordGitStart($observed);

        return $winner;
    }

    /**
     * The project's mounts from its verified export, writable only while the folder passed the write check.
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     */
    private function folderMountsOf(SessionProject $record, ProjectFolder $folder): ProjectMountConfiguration
    {
        $missing = ProjectFolderRefused::unknownExport($folder->export_id);
        $export = $this->exports->find($folder->export_id)->getOrThrow($missing);
        $containerFolder = $this->projectResolver->one($record->project_id)->resolve()->container_folder;

        return new ProjectMountConfiguration(
            $record->project_id,
            $export,
            $containerFolder,
            $folder->allows_direct_write,
            folderGeneration: $folder->generation,
        );
    }
}
