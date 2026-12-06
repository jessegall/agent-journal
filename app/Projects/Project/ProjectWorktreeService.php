<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Jobs\RemoveProjectCheckout;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Gives an agent its own linked Git worktree of an exported project: reserved once per agent and environment, made by
 * the project manager on the repository mounted at its machine path, so Git's links hold on the machine as well, and
 * reused as it is while the folder keeps its generation.
 */
final readonly class ProjectWorktreeService
{
    public function __construct(
        private ProjectFolderService $folders,
        private ProjectExportCatalogue $exports,
        private Dispatcher $jobs,
        #[Resolver]
        private ProjectWorktreeResolver $projectWorktreeResolver,
        #[Resolver]
        private AgentSessionResolver $agentSessionResolver,
        #[Resolver]
        private ProjectFolderResolver $projectFolderResolver,
    ) {}

    /**
     * The agent's worktree of the folder's project, made at the session's start commit or found by the manager when it
     * is not ready for the folder yet; a manager answer lost on the way is asked again under the same operation.
     */
    public function checkoutFor(ProjectFolder $folder, string $agentId, string $startCommit): ProjectWorktree
    {
        $tree = $this->worktreeOf($folder, $agentId);

        $tree->assertNotRemoving();

        if ($tree->isReadyFor($folder)) {
            return $tree;
        }

        if ($tree->needsPreparingFor($folder)) {
            $tree->prepareFor($folder);
        }

        $tree->settle($this->receiptOf($folder, $tree, 'make', [$startCommit]));

        return $tree;
    }

    /**
     * Removes an agent's checkout for the owner, keeping its branch, while the agent runs no session: the manager
     * removes it only when nothing in it would be lost, and otherwise it stays with the reason.
     *
     * @throws ProjectFolderRefused when a session of the agent still runs
     */
    public function remove(string $treeId): ProjectWorktree
    {
        $tree = $this->projectWorktreeResolver->byId($treeId)->locked()->one()->resolve();

        if ($this->agentSessionResolver->liveOf($tree->agent_id)->optional()->resolve()->isDefined()) {
            throw ProjectFolderRefused::worktreeInUse($tree->id);
        }

        $tree->startRemoving();

        if ($tree->status === ProjectWorktreeStatus::Removing) {
            $this->jobs->dispatch(new RemoveProjectCheckout($tree->id, $tree->operation_id));
        }

        return $tree;
    }

    public function removalReceipt(ProjectWorktree $tree): WorktreeReceiptData
    {
        $folder = $this->projectFolderResolver->ofProject($tree->project_id)->one()->resolve();

        return $this->receiptOf($folder, $tree, 'remove');
    }

    public function queuePendingRemovals(): void
    {
        foreach ($this->projectWorktreeResolver->pendingRemovals()->resolve() as $tree) {
            $this->jobs->dispatch(new RemoveProjectCheckout($tree->id, $tree->operation_id));
        }
    }

    /**
     * @param  list<string>  $arguments  what the action takes beyond the worktree, such as a new checkout's commit
     */
    private function receiptOf(
        ProjectFolder $folder,
        ProjectWorktree $tree,
        string $action,
        array $arguments = [],
    ): WorktreeReceiptData {
        $export = $this->exports->find($folder->export_id)->getOrThrow(
            ProjectFolderRefused::unknownExport($folder->export_id),
        );

        $command = [
            ProjectFolderService::PROJECT_SCRIPT_FOLDER.'/worktree.php',
            $action,
            $folder->id,
            $tree->operation_id,
            $tree->id,
            $tree->branch,
            $tree->relative_path,
            ...$arguments,
        ];

        return $this->folders->runProjectCommand(
            $command,
            $export->daemonPath,
            $export->hostPath,
            $tree->operation_id,
            WorktreeReceiptData::class,
        );
    }

    /**
     * The agent's worktree of the folder's project, reserved now when it has none; a start that reserved it at the same
     * moment shares the one it made.
     */
    private function worktreeOf(ProjectFolder $folder, string $agentId): ProjectWorktree
    {
        $existing = $this->projectWorktreeResolver->ofAgentIn($folder->project_id, $agentId)->locked()->optional()->resolve();

        return $existing->getOrCall(fn (): ProjectWorktree => $this->reservedWorktreeOf($folder, $agentId));
    }

    private function reservedWorktreeOf(ProjectFolder $folder, string $agentId): ProjectWorktree
    {
        $reserved = ProjectWorktree::create($folder, $agentId);

        return $reserved ?? $this->projectWorktreeResolver->ofAgentIn($folder->project_id, $agentId)->locked()->one()->resolve();
    }
}
