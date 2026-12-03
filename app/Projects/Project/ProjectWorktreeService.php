<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Models\AgentSession;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Environment;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Sessions\Models\SessionPolicy;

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
    ) {}

    /**
     * The agent's worktree of the folder's project in its default environment, made or found by the manager when it
     * is not ready for the folder yet; a manager answer lost on the way is asked again under the same operation.
     */
    public function checkoutFor(ProjectFolder $folder, string $agentId): ProjectWorktree
    {
        $environmentId = Environment::findDefaultOf($folder->project_id)->id;

        $tree = ProjectWorktree::findLockedOfAgentIn($folder->project_id, $environmentId, $agentId)
            ?? ProjectWorktree::create($folder, $environmentId, $agentId);

        if ($tree->isReadyFor($folder)) {
            return $tree;
        }

        if ($tree->needsPreparingFor($folder)) {
            $tree->prepareFor($folder);
        }

        $tree->settle($this->receiptOf($folder, $tree, 'make'));

        return $tree;
    }

    /**
     * Removes an agent's checkout for the owner, keeping its branch, while no session of the agent works in the
     * project: the manager removes it only when nothing in it would be lost, and otherwise it stays with the reason.
     *
     * @throws ProjectFolderRefused when a session of the agent still works in the project
     */
    public function remove(string $treeId): ProjectWorktree
    {
        $tree = ProjectWorktree::findLocked($treeId);
        $live = AgentSession::findLiveOf($tree->agent_id);

        if ($live !== null && SessionPolicy::resolveWorkspaceOf($live->id)->isDefined()) {
            throw ProjectFolderRefused::worktreeInUse($tree->id);
        }

        $tree->startRemoving();
        $tree->settleRemoval($this->receiptOf(ProjectFolder::findLockedOfProject($tree->project_id), $tree, 'remove'));

        return $tree;
    }

    private function receiptOf(ProjectFolder $folder, ProjectWorktree $tree, string $action): WorktreeReceiptData
    {
        $export = $this->exports->find($folder->export_id)->getOrThrow(
            ProjectFolderRefused::unknownExport($folder->export_id),
        );

        $command = [
            ProjectFolderService::MANAGER_FOLDER.'/worktree.php',
            $action,
            $folder->id,
            $tree->operation_id,
            $tree->id,
            $tree->branch,
            $tree->relative_path,
        ];

        return $this->folders->runManager(
            $command,
            $export->daemonPath,
            $export->hostPath,
            $tree->operation_id,
            WorktreeReceiptData::class,
        );
    }
}
