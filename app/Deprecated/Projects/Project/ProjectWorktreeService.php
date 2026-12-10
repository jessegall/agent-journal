<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Project;

use App\Deprecated\Projects\Data\WorktreeReceiptData;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Models\ProjectWorktree;
use App\Deprecated\Resolvers\Projects\ProjectResolver;
use App\Deprecated\Projects\Project\ProjectFolderService;
use App\Deprecated\Projects\Project\ProjectExportCatalogue;

/**
 * Gives an agent its own linked Git worktree of an exported project: reserved once per agent and environment, made by
 * the project manager on the repository mounted at its machine path, so Git's links hold on the machine as well, and
 * reused as it is while the folder keeps its generation.
 *
 * @deprecated
 */
final readonly class ProjectWorktreeService
{
    public function __construct(
        private ProjectFolderService $folders,
        private ProjectExportCatalogue $exports,
    ) {}

    public function removalReceipt(ProjectWorktree $tree): WorktreeReceiptData
    {
        $folder = ProjectResolver::one($tree->project_id)->resolve()->attached_folder;

        $command = $tree->worktreeCommand($folder->id, 'remove');

        return $this->receiptFor($folder->export_id, $tree->operation_id, $command);
    }

    /**
     * Runs a worktree command of the folder manager on the folder's export and answers its receipt.
     *
     * @param  list<string>  $command
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     */
    public function receiptFor(string $exportId, string $operationId, array $command): WorktreeReceiptData
    {
        $export = $this->exports->find($exportId)->getOrThrow(ProjectFolderRefused::unknownExport($exportId));

        return $this->folders->runProjectCommand(
            $command,
            $export->daemonPath,
            $export->hostPath,
            $operationId,
            WorktreeReceiptData::class,
        );
    }
}
