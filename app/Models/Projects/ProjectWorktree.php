<?php

declare(strict_types=1);

namespace App\Models\Projects;

use App\Concerns\BoundedReads;
use App\Concerns\InsertsAbsentRows;
use App\Concerns\Linkable;
use App\Files\Values\RelativeWorkspacePath;
use App\Models\Support\JournalModel;
use App\Projects\Data\WorktreeReceiptData;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Records\Contracts\ReadableModel;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
        $this->folder_generation = $folder->generation;
        $this->operation_id = strtolower((string) Str::ulid());
        $this->status = ProjectWorktreeStatus::Preparing;
        $this->diagnostic = null;
        $this->saveAndAssert();
    }

    /**
     * Takes the manager's answer for the current operation: the checkout it made or found is ready on its branch, or
     * it failed with the diagnostic; an answer to another operation changes nothing.
     */
    public function settle(WorktreeReceiptData $receipt): void
    {
        if ($this->status !== ProjectWorktreeStatus::Preparing || ! $receipt->answers($this->id, $this->operation_id)) {
            return;
        }

        if ($receipt->diagnostic !== null || $receipt->branch === null) {
            $this->status = ProjectWorktreeStatus::Failed;
            $this->diagnostic = $receipt->diagnostic ?? 'branch_missing';
            $this->saveAndAssert();

            return;
        }

        $this->branch = $receipt->branch;
        $this->base_commit ??= $receipt->baseCommit;
        $this->status = ProjectWorktreeStatus::Ready;
        $this->saveAndAssert();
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
        return $this->status === ProjectWorktreeStatus::Failed || $this->folder_generation !== $folder->generation;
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
    protected function ofAgentIn(Builder $query, string $projectId, string $environmentId, string $agentId): void
    {
        $query->where('project_id', $projectId)->where('environment_id', $environmentId)->where('agent_id', $agentId);
    }
}
