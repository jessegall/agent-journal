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
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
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
 * @property string $environment_id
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
    use InsertsAbsentRows;
    use Linkable;

    /**
     * The most worktrees one page of the Projects page shows.
     */
    private const int PAGE_SIZE_LIMIT = 20;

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
     * Reserves the agent's worktree of the folder's project in the environment, on its own branch and path; two starts
     * reserving it at once share one row, the one already there.
     */
    public static function create(ProjectFolder $folder, string $environmentId, string $agentId): self
    {
        $tree = new self();
        $tree->project_id = $folder->project_id;
        $tree->environment_id = $environmentId;
        $tree->agent_id = $agentId;
        $tree->folder_generation = $folder->generation;
        $tree->branch = "journal/{$environmentId}/{$agentId}";
        $tree->relative_path = RelativeWorkspacePath::agentWorktree($environmentId, $agentId)->path;
        $tree->status = ProjectWorktreeStatus::Preparing;
        $tree->operation_id = strtolower((string) Str::ulid());
        $tree->insertIfAbsent();

        return self::findOfAgentIn($folder->project_id, $environmentId, $agentId);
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
    public function settleRemoval(WorktreeReceiptData $receipt): void
    {
        if ($this->status !== ProjectWorktreeStatus::Removing || ! $receipt->replies($this->id, $this->operation_id)) {
            return;
        }

        $this->status = $receipt->isRemoved ? ProjectWorktreeStatus::Removed : ProjectWorktreeStatus::Ready;
        $this->diagnostic = $receipt->diagnostic;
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
     * The agent's worktree of the project in the environment, once it is reserved.
     */
    public static function findOfAgentIn(string $projectId, string $environmentId, string $agentId): self
    {
        return self::query()->ofAgentIn($projectId, $environmentId, $agentId)->sole();
    }

    /**
     * The agent's worktree of the project in the environment, locked for the change; none before it is reserved.
     */
    public static function findLockedOfAgentIn(string $projectId, string $environmentId, string $agentId): self|null
    {
        return self::query()->ofAgentIn($projectId, $environmentId, $agentId)->lockForUpdate()->first();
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
    protected function ofAgentIn(Builder $query, string $projectId, string $environmentId, string $agentId): void
    {
        $query->where('project_id', $projectId)->where('environment_id', $environmentId)->where('agent_id', $agentId);
    }
}
