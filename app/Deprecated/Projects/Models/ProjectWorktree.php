<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Models;

use App\Agents\Models\Agent;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Projects\Data\WorktreeReceiptData;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Events\ProjectWorktreeChanged;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Project\ProjectFolderService;
use App\Deprecated\Projects\Resources\ProjectWorktreeResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\Files\Dtos\RelativeWorkspacePath;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Deprecated\Projects\Models\ProjectFolder;
use App\Deprecated\Projects\Models\Project;

/**
 * One agent's linked Git worktree of an exported project in one environment, on a branch of its own: it is made once
 * for a folder generation and reused across turns, switches and restarts with its files as the agent left them.
 *
 * @property string $id
 * @property string $project_id
 * @property string $agent_id
 * @property int $folder_generation
 * @property string $branch
 * @property string|null $base_commit
 * @property string $relative_path
 * @property ProjectWorktreeStatus $status
 * @property string $operation_id
 * @property string|null $diagnostic
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Agent $agent
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProjectWorktree extends JournalModel
{
    /**
     * The most worktrees one removal sweep reads.
     */
    public const int REMOVAL_SWEEP_LIMIT = 20;

    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'folder_generation' => 'integer',
            'status' => ProjectWorktreeStatus::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the agent's worktree of the folder's project, on its own branch and path. The caller has asked that the
     * agent has none yet.
     */
    public static function create(ProjectFolder $folder, string $agentId): self
    {
        $projectId = $folder->project_id;
        $tree = new self();
        $tree->prepare($folder, $agentId, $projectId);

        $tree->saveAndAssert();

        return $tree;
    }

    // ----------[ Mutations ]----------

    /**
     * Makes the worktree again for the folder's current generation under a new operation, keeping its branch and path.
     */
    public function prepareFor(ProjectFolder $folder): void
    {
        if ($this->status === ProjectWorktreeStatus::Removed) {
            $this->base_commit = null;
        }

        $this->folder_generation = $folder->generation;
        $this->operation_id = strtolower((string) Str::ulid());
        $this->status = ProjectWorktreeStatus::Preparing;
        $this->diagnostic = null;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    /**
     * Takes the manager's answer for the current operation: the checkout it made or found is ready on its branch, or
     * it failed with the diagnostic; an answer to another operation changes nothing.
     */
    public function settle(WorktreeReceiptData $receipt): void
    {
        if ($this->hasStalePreparationReceipt($receipt)) {
            return;
        }

        if ($this->hasFailedPreparation($receipt)) {
            $this->recordSetupFailure($receipt);

            return;
        }

        $this->recordReadyWorktree($receipt);
    }

    /**
     * Marks the owner's removal under a new operation, so only the manager's answer to it settles the removal.
     */
    public function startRemoving(): void
    {
        if ($this->isRemovingOrRemoved()) {
            return;
        }

        $this->operation_id = strtolower((string) Str::ulid());
        $this->status = ProjectWorktreeStatus::Removing;
        $this->diagnostic = null;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    /**
     * Takes the manager's answer to the removal: the checkout is gone with its branch kept, or it stays ready with the
     * diagnostic why it was kept; an answer to another operation changes nothing.
     */
    public function settleRemoval(string $operationId, bool $isRemoved, string|null $diagnostic = null): void
    {
        if ($this->hasStaleRemovalReceipt($operationId)) {
            return;
        }

        $this->status = $isRemoved ? ProjectWorktreeStatus::Removed : ProjectWorktreeStatus::Ready;
        $this->diagnostic = $diagnostic;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    /**
     * Raises the worktree's new status, once its row is saved.
     */
    private function raiseChanged(): void
    {
        $this->raise(new ProjectWorktreeChanged($this->project_id, $this->id, $this->status, new DateTimeImmutable()));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the worktree is being removed by this operation.
     */
    public function isRemovingFor(string $operationId): bool
    {
        return $this->status === ProjectWorktreeStatus::Removing && $this->operation_id === $operationId;
    }

    /**
     * Whether the worktree is ready for the folder as it is now, so a start uses it as it is.
     */
    public function isReadyFor(ProjectFolder $folder): bool
    {
        return $this->status === ProjectWorktreeStatus::Ready && $this->folder_generation === $folder->generation;
    }

    /**
     * Whether the worktree must be made again: it failed, or it was made for an earlier generation of the folder.
     */
    public function needsPreparingFor(ProjectFolder $folder): bool
    {
        return in_array($this->status, [ProjectWorktreeStatus::Failed, ProjectWorktreeStatus::Removed], true)
            || $this->folder_generation !== $folder->generation;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectWorktreeResource
    {
        return ProjectWorktreeResource::from($this);
    }

    /**
     * The folder manager's command that runs the action on this worktree of the folder.
     *
     * @param  list<string>  $arguments  what the action takes beyond the worktree, such as a new checkout's commit
     * @return list<string>
     */
    public function worktreeCommand(string $folderId, string $action, array $arguments = []): array
    {
        return [
            ProjectFolderService::PROJECT_SCRIPT_FOLDER.'/worktree.php',
            $action,
            $folderId,
            $this->operation_id,
            $this->id,
            $this->branch,
            $this->relative_path,
            ...$arguments,
        ];
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Agent, $this>
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    // ----------[ Asserts ]----------

    /**
     * @throws ProjectFolderRefused when the manager could not make the worktree
     */
    public function assertReady(): void
    {
        if ($this->status !== ProjectWorktreeStatus::Ready) {
            throw ProjectFolderRefused::worktreeNotMade((string) $this->diagnostic);
        }
    }

    /**
     * @throws ProjectFolderRefused
     */
    public function assertNotRemoving(): void
    {
        if ($this->status === ProjectWorktreeStatus::Removing) {
            throw ProjectFolderRefused::worktreeRemovalPending($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function recordSetupFailure(WorktreeReceiptData $receipt): void
    {
        $this->status = ProjectWorktreeStatus::Failed;
        $this->diagnostic = $receipt->diagnostic ?? 'branch_missing';
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    private function recordReadyWorktree(WorktreeReceiptData $receipt): void
    {
        $this->branch = $receipt->branch;
        $this->base_commit ??= $receipt->baseCommit;
        $this->status = ProjectWorktreeStatus::Ready;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    private function prepare(ProjectFolder $folder, string $agentId, string $projectId): void
    {
        $this->project_id = $projectId;
        $this->agent_id = $agentId;
        $this->folder_generation = $folder->generation;
        $this->branch = "journal/{$projectId}/{$agentId}";
        $this->relative_path = RelativeWorkspacePath::agentWorktree($projectId, $agentId)->path;
        $this->status = ProjectWorktreeStatus::Preparing;
        $this->operation_id = strtolower((string) Str::ulid());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest();
    }

    /**
     * The worktrees as a page lists them: newest first, with their agents.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listedNewestFirst(Builder $query): void
    {
        $query->with('agent')->newestFirst();
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function retained(Builder $query): void
    {
        $query->whereNot('status', ProjectWorktreeStatus::Removed);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgentIn(Builder $query, string $projectId, string $agentId): void
    {
        $query->where('project_id', $projectId)->where('agent_id', $agentId);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function removing(Builder $query): void
    {
        $query->where('status', ProjectWorktreeStatus::Removing)->oldest('id');
    }

    /**
     * The worktrees waiting to be removed, oldest first, at most one sweep's worth.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function removingBatch(Builder $query): void
    {
        $query->removing()->limit(self::REMOVAL_SWEEP_LIMIT);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forOperation(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
    }

    /**
     * The project the record belongs to.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    private function isRemovingOrRemoved(): bool
    {
        return in_array($this->status, [ProjectWorktreeStatus::Removing, ProjectWorktreeStatus::Removed], true);
    }

    private function hasStalePreparationReceipt(WorktreeReceiptData $receipt): bool
    {
        return $this->status !== ProjectWorktreeStatus::Preparing || ! $receipt->replies($this->id, $this->operation_id);
    }

    private function hasFailedPreparation(WorktreeReceiptData $receipt): bool
    {
        return $receipt->diagnostic !== null || $receipt->branch === null;
    }

    private function hasStaleRemovalReceipt(string $operationId): bool
    {
        return $this->status !== ProjectWorktreeStatus::Removing || $operationId !== $this->operation_id;
    }
}
