<?php

declare(strict_types=1);

namespace App\Projects\Commands\PrepareSessionWorkspaces;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\ProjectFolderService;
use App\Projects\Project\ProjectWorktreeService;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;

/**
 * Records, at the session's first run in each project, the Git commit and branch of its folder, then makes the agent's
 * worktree of a project it works on in a worktree at that commit, so a checkout is made at the start even when the
 * folder moved on since.
 */
final readonly class PrepareSessionWorkspacesHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock, Load('projects')]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private ProjectFolderService $folders,
        private ProjectWorktreeService $worktrees,

    ) {}

    /**
     * @throws ProjectFolderRefused naming a project whose folder is not ready, or whose worktree cannot be made
     */
    public function handle(PrepareSessionWorkspacesCommand $command): void
    {
        $session = $this->session->resolve();

        foreach ($session->projects as $record) {
            $folder = $this->readyFolderOf($record);

            $this->recordGitStartOf($record, $folder);

            if ($record->mode === WorkspaceMode::Worktree) {
                $this->checkOut($session, $record, $folder);
            }
        }
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready
     */
    private function readyFolderOf(SessionProject $record): ProjectFolder
    {
        $refusal = ProjectFolderRefused::notReady($record->project_id);

        return ProjectResolver::one($record->project_id)->resolve()->ready_folder->getOrThrow($refusal);
    }

    /**
     * An unreadable repository refuses the start, and a project whose start is recorded keeps it.
     *
     * @throws ProjectFolderRefused when the repository cannot be read
     */
    private function recordGitStartOf(SessionProject $record, ProjectFolder $folder): void
    {
        if ($record->hasRecordedGitStart()) {
            return;
        }

        $observed = $this->folders->observeGit($folder->export_id, '');

        if ($observed->diagnostic !== null) {
            throw ProjectFolderRefused::gitUnreadable($observed->diagnostic);
        }

        $record->recordGitStart($observed);
    }

    /**
     * The agent's worktree of the folder's project, made at the session's start commit or found by the manager when
     * it is not ready for the folder yet; a manager answer lost on the way is asked again under the same operation.
     *
     * @throws ProjectFolderRefused when the start commit is missing
     */
    private function checkOut(AgentSession $session, SessionProject $record, ProjectFolder $folder): void
    {
        $startCommit = $record->start_commit ?? throw ProjectFolderRefused::noStartCommit($record->project_id);
        $tree = $this->worktreeOf($session->agent_id, $folder);

        $tree->assertNotRemoving();

        if ($tree->isReadyFor($folder)) {
            return;
        }

        if ($tree->needsPreparingFor($folder)) {
            $tree->prepareFor($folder);
        }

        $worktreeCommand = $tree->worktreeCommand($folder->id, 'make', [$startCommit]);
        $receipt = $this->worktrees->receiptFor($folder->export_id, $tree->operation_id, $worktreeCommand);
        $tree->settle($receipt);
    }

    /**
     * The agent's worktree of the folder's project, reserved now when it has none.
     */
    private function worktreeOf(string $agentId, ProjectFolder $folder): ProjectWorktree
    {
        $agent = AgentResolver::one($agentId)->locked()->resolve();
        $existing = $agent->worktreeIn($folder->project_id);

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return $agent->createProjectWorktree($folder);
    }
}
