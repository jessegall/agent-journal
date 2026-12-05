<?php

declare(strict_types=1);

namespace App\Projects\Models;

use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Projects\Dtos\FolderOperation;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\ProjectFolderStatus;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectFolderFailed;
use App\Projects\Events\ProjectFolderPreparationStarted;
use App\Projects\Events\ProjectFolderPrepared;
use App\Projects\Events\ProjectFolderRemoved;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Resources\ProjectFolderResource;
use App\Records\Contracts\ReadableModel;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * The exported folder a project lives in: which export, the identity of its source once verified, and the preparation
 * under way. Only the preparation of the current generation and operation may settle it, so a late callback of an
 * earlier one changes nothing.
 *
 * @property string $id
 * @property string $project_id
 * @property string $export_id
 * @property string|null $source_identity
 * @property int $generation
 * @property string $operation_id
 * @property-read FolderOperation $operation
 * @property ProjectFolderStatus $status
 * @property string|null $diagnostic
 * @property bool $allows_direct_write
 * @property string|null $write_diagnostic
 * @property bool $allows_worktrees
 * @property string|null $worktree_diagnostic
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Project $project
 *
 * @mixin \Eloquent
 */
final class ProjectFolder extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use InsertsAbsentRecords;
    use Linkable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'generation' => 'integer',
            'status' => ProjectFolderStatus::class,
            'allows_direct_write' => 'boolean',
            'allows_worktrees' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Reserves the export for the project and starts its first preparation; reserving the same pair again answers
     * the row already there, and an export or project taken by another pair answers nothing.
     */
    public static function create(Project $project, string $export): self|null
    {
        $folder = new self();
        $folder->project_id = $project->id;
        $folder->export_id = $export;
        $folder->generation = 1;
        $folder->operation_id = strtolower((string) Str::ulid());
        $folder->status = ProjectFolderStatus::Preparing;
        $folder->insertIfAbsent();

        return self::findOfPair($project->id, $export);
    }

    // ----------[ Mutations ]----------

    /**
     * The preparation verified the folder: it is ready, once, unless its source is not the one verified before.
     */
    public function verify(
        string $operation,
        int $generation,
        string $identity,
        string|null $writeDiagnostic,
        string|null $worktreeDiagnostic,
    ): void {
        if (! $this->awaits($operation, $generation)) {
            return;
        }

        if ($this->source_identity !== null && $this->source_identity !== $identity) {
            $this->fail($operation, $generation, 'source_identity_changed');

            return;
        }

        $this->markVerified($identity, $writeDiagnostic, $worktreeDiagnostic);
        $this->saveAndAssert();
        $this->raise(new ProjectFolderPrepared($this->project_id, CarbonImmutable::now()));
    }

    /**
     * A failed folder is prepared again under a new generation and operation, so a late answer to the failed one
     * changes nothing; a folder preparing or ready is left as it is.
     */
    public function retry(): void
    {
        $this->prepareAgainFrom(ProjectFolderStatus::Failed);
    }

    /**
     * A ready folder is checked again under a new generation and operation, such as after its owner gave the agents'
     * user write access; until the new check answers, no agent is granted it.
     */
    public function checkAgain(): void
    {
        $this->prepareAgainFrom(ProjectFolderStatus::Ready);
    }

    /**
     * Removes the folder from the projects agents may work in: its contents, history and ids stay, and the generation
     * moves on, so a late answer of an earlier preparation changes nothing.
     */
    public function remove(): void
    {
        if ($this->status === ProjectFolderStatus::Removed) {
            return;
        }

        $this->status = ProjectFolderStatus::Removed;
        $this->generation++;
        $this->saveAndAssert();
        $this->raise(new ProjectFolderRemoved($this->project_id, new DateTimeImmutable()));
    }

    /**
     * Brings a removed folder back to be prepared and verified again under a new operation; any other folder stays as
     * it is.
     */
    public function reattach(): void
    {
        $this->prepareAgainFrom(ProjectFolderStatus::Removed);
    }

    /**
     * A folder in the status is prepared again under a new generation and operation; any other stays as it is.
     */
    private function prepareAgainFrom(ProjectFolderStatus $status): void
    {
        if ($this->status !== $status) {
            return;
        }

        $this->generation++;
        $this->operation_id = strtolower((string) Str::ulid());
        $this->status = ProjectFolderStatus::Preparing;
        $this->diagnostic = null;
        $this->saveAndAssert();
        $this->raise(new ProjectFolderPreparationStarted($this->project_id, new DateTimeImmutable()));
    }

    /**
     * The preparation failed with the diagnostic.
     */
    public function fail(string $operation, int $generation, string $diagnostic): void
    {
        if (! $this->awaits($operation, $generation)) {
            return;
        }

        $this->status = ProjectFolderStatus::Failed;
        $this->diagnostic = $diagnostic;
        $this->saveAndAssert();
        $this->raise(new ProjectFolderFailed($this->project_id, new DateTimeImmutable()));
    }

    // ----------[ Predicates ]----------

    public function isRemoved(): bool
    {
        return $this->status === ProjectFolderStatus::Removed;
    }

    /**
     * Whether the folder waits on this very preparation: the current generation's operation, still preparing.
     */
    public function awaits(string $operation, int $generation): bool
    {
        return $this->status === ProjectFolderStatus::Preparing
            && $this->generation === $generation
            && $this->operation_id === $operation;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectFolderResource
    {
        return ProjectFolderResource::from($this);
    }

    // ----------[ Accessors ]----------

    /**
     * The preparation under way, whose answer alone may settle the folder.
     *
     * @return Attribute<FolderOperation, never>
     */
    protected function operation(): Attribute
    {
        return Accessor::get(fn () => new FolderOperation($this->id, $this->operation_id, $this->generation));
    }

    // ----------[ Asserts ]----------

    /**
     * An agent works only in a verified folder, and in its own worktree only where the check found worktrees work.
     *
     * @throws ProjectFolderRefused when the folder is not ready or does not offer the mode
     */
    public function assertUsableIn(WorkspaceMode $mode): void
    {
        if ($this->status !== ProjectFolderStatus::Ready) {
            throw ProjectFolderRefused::notReady($this->project_id);
        }

        if ($mode === WorkspaceMode::Worktree && ! $this->allows_worktrees) {
            throw ProjectFolderRefused::worktreesNotOffered((string) $this->worktree_diagnostic);
        }
    }

    // ----------[ Internals ]----------

    private function markVerified(string $identity, string|null $writeDiagnostic, string|null $worktreeDiagnostic): void
    {
        $this->source_identity = $identity;
        $this->diagnostic = null;
        $this->allows_direct_write = $writeDiagnostic === null;
        $this->write_diagnostic = $writeDiagnostic;
        $this->allows_worktrees = $worktreeDiagnostic === null;
        $this->worktree_diagnostic = $worktreeDiagnostic;
        $this->status = ProjectFolderStatus::Ready;
    }

    // ----------[ Queries ]----------

    /**
     * The folder of the export, whichever project holds it.
     */
    public static function findOfExport(string $export): self|null
    {
        return self::query()->ofExport($export)->first();
    }

    /**
     * The folders of these exports, by export id; an export no project holds is left out.
     *
     * @param  list<string>  $exports
     * @return array<string, self>
     */
    public static function findOfExports(array $exports): array
    {
        return self::query()->ofExports($exports)->with('project')->limit(count($exports))->get()->keyBy('export_id')->all();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The folder with this id, locked until the transaction ends.
     */
    public static function findLocked(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->sole();
    }

    /**
     * The project's folder, locked for the change; a project made otherwise has none, and asking for it fails.
     */
    public static function findLockedOfProject(string $projectId): self
    {
        return self::query()->ofProject($projectId)->lockForUpdate()->sole();
    }

    public static function findOfProject(string $projectId): self
    {
        return self::query()->ofProject($projectId)->sole();
    }

    /**
     * The project's folder, locked while an agent is given it, whatever its state; none for a project without one.
     */
    public static function findLockedDestination(string $projectId): self|null
    {
        return self::query()->ofProject($projectId)->lockForUpdate()->first();
    }

    /**
     * The folder reserved for exactly this project and export, if they were reserved together.
     */
    public static function findOfPair(string $projectId, string $export): self|null
    {
        return self::query()->ofProject($projectId)->ofExport($export)->first();
    }

    /**
     * The folder as a workspace an agent works in, directly or in its own linked worktree.
     */
    public function resolveWorkspace(WorkspaceMode $mode): ProjectWorkspace
    {
        return new ProjectWorkspace($this->project_id, $this->id, $mode);
    }

    /**
     * The folder under its id when it is verified and ready.
     */
    public static function findReady(string $id): self|null
    {
        return self::query()->whereKey($id)->ready()->first();
    }

    /**
     * Whether the project's ready folder lets agents work in linked worktrees of their own.
     */
    public static function hasWorktreesIn(string $projectId): bool
    {
        return self::query()->ofProject($projectId)->ready()->allowingWorktrees()->exists();
    }

    /**
     * The project's folder an agent may read now: verified and ready; none while it prepares, failed or was removed.
     */
    public static function findReadyOfProject(string $projectId): self|null
    {
        return self::query()->ofProject($projectId)->ready()->first();
    }

    /**
     * The ready folders of these projects, by project id; a project with none ready is missing from the answer.
     *
     * @param  list<string>  $ids
     * @return array<string, self>
     */
    public static function findReadyOfProjects(array $ids): array
    {
        return self::query()->ofProjects($ids)->ready()->limit(count($ids))->get()->keyBy('project_id')->all();
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $ids
     */
    #[Scope]
    protected function ofProjects(Builder $query, array $ids): void
    {
        $query->whereIn('project_id', $ids);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function removedProjectIds(Builder $query): void
    {
        $query->select('project_id')->where('status', ProjectFolderStatus::Removed);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function allowingWorktrees(Builder $query): void
    {
        $query->where('allows_worktrees', true);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ready(Builder $query): void
    {
        $query->where('status', ProjectFolderStatus::Ready);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * @param  Builder<self>  $query
     * @param  list<string>  $exports
     */
    #[Scope]
    protected function ofExports(Builder $query, array $exports): void
    {
        $query->whereIn('export_id', $exports);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofExport(Builder $query, string $export): void
    {
        $query->where('export_id', $export);
    }
}
