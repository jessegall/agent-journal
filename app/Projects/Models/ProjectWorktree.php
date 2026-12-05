<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Agents\Models\Agent;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Events\ProjectWorktreeChanged;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Resources\ProjectWorktreeResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use App\Support\Files\Dtos\RelativeWorkspacePath;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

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
 *
 * @mixin \Eloquent
 */
final class ProjectWorktree extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
    use Linkable;

    /**
     * The most worktrees one page of the Projects page shows.
     */
    private const int PAGE_SIZE_LIMIT = 20;

    private const int REMOVAL_SWEEP_LIMIT = 20;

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
     * Reserves the agent's worktree of the folder's project, on its own branch and path; two starts reserving it at
     * once share one row, the one already there.
     */
    public static function create(ProjectFolder $folder, string $agentId): self
    {
        $projectId = $folder->project_id;
        $tree = new self();
        $tree->prepare($folder, $agentId, $projectId);
        $tree->insertIfAbsent();

        return self::findOfAgentIn($projectId, $agentId);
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
        if ($this->status !== ProjectWorktreeStatus::Preparing || ! $receipt->replies($this->id, $this->operation_id)) {
            return;
        }

        if ($receipt->diagnostic !== null || $receipt->branch === null) {
            $this->status = ProjectWorktreeStatus::Failed;
            $this->diagnostic = $receipt->diagnostic ?? 'branch_missing';
            $this->saveAndAssert();
            $this->raiseChanged();

            return;
        }

        $this->branch = $receipt->branch;
        $this->base_commit ??= $receipt->baseCommit;
        $this->status = ProjectWorktreeStatus::Ready;
        $this->saveAndAssert();
        $this->raiseChanged();
    }

    /**
     * Marks the owner's removal under a new operation, so only the manager's answer to it settles the removal.
     */
    public function startRemoving(): void
    {
        if (in_array($this->status, [ProjectWorktreeStatus::Removing, ProjectWorktreeStatus::Removed], true)) {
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
    public function settleRemoval(string $operationId, bool $isRemoved, string|null $diagnostic): void
    {
        if ($this->status !== ProjectWorktreeStatus::Removing || $operationId !== $this->operation_id) {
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectWorktreeResource
    {
        return ProjectWorktreeResource::from($this);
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

    // ----------[ Queries ]----------

    /**
     * The worktree under its id, locked for the change.
     */
    public static function findLocked(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->sole();
    }

    /**
     * One page of the project's worktrees, newest first, with their agents loaded.
     *
     * @return LengthAwarePaginator<int, self>
     */
    public static function findPageOfProject(string $projectId, int $page): LengthAwarePaginator
    {
        $query = self::query()->inProject($projectId)->with('agent')->newestFirst();
        $last = max(1, (int) ceil($query->count() / self::PAGE_SIZE_LIMIT));

        return $query->paginate(self::PAGE_SIZE_LIMIT, page: min($page, $last));
    }

    /**
     * Whether the project still keeps a checkout of an agent on disk.
     */
    public static function hasRetainedIn(string $projectId): bool
    {
        return self::query()->inProject($projectId)->retained()->exists();
    }

    /**
     * The agent's worktree of the project, once it is reserved.
     */
    public static function findOfAgentIn(string $projectId, string $agentId): self
    {
        return self::query()->ofAgentIn($projectId, $agentId)->sole();
    }

    /**
     * The agent's worktree of the project, locked for the change; none before it is reserved.
     */
    public static function findLockedOfAgentIn(string $projectId, string $agentId): self|null
    {
        return self::query()->ofAgentIn($projectId, $agentId)->lockForUpdate()->first();
    }

    public static function findRemoval(string $treeId, string $operationId): self|null
    {
        return self::query()->whereKey($treeId)->removing()->forOperation($operationId)->first();
    }

    /**
     * @return list<self>
     */
    public static function findPendingRemovals(): array
    {
        $pending = self::query()->removing()->limit(self::REMOVAL_SWEEP_LIMIT)->get();

        return array_values($pending->all());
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forOperation(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
    }
}
