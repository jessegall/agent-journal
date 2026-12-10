<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Models;

use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Projects\Dtos\FolderOperation;
use App\Deprecated\Projects\Dtos\ProjectOwner;
use App\Deprecated\Projects\Dtos\ProjectWorkspace;
use App\Deprecated\Projects\Enums\ProjectFolderStatus;
use App\Deprecated\Projects\Enums\WorkspaceMode;
use App\Deprecated\Projects\Events\ProjectFolderFailed;
use App\Deprecated\Projects\Events\ProjectFolderPreparationStarted;
use App\Deprecated\Projects\Events\ProjectFolderPrepared;
use App\Deprecated\Projects\Events\ProjectFolderRemoved;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use App\Deprecated\Projects\Resources\ProjectFolderResource;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Deprecated\Projects\Models\Project;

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
 * @property ProjectFolderStatus $status
 * @property string|null $diagnostic
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property bool $allows_direct_write
 * @property string|null $write_diagnostic
 * @property bool $allows_worktrees
 * @property string|null $worktree_diagnostic
 * @property-read FolderOperation $operation
 * @property-read Project $project
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProjectFolder extends JournalModel implements RootModel
{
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
     * Reserves the export for the project and starts its first preparation. The caller has asked that neither is
     * reserved yet.
     */
    public static function create(Project $project, string $export): self
    {
        $folder = new self();
        $folder->prepareFolder($project, $export);

        $folder->saveAndAssert();

        return $folder;
    }

    // ----------[ Mutations ]----------

    /**
     * The preparation verified the folder: it is ready, once, unless its source is not the one verified before.
     */
    public function verify(
        string $operation,
        int $generation,
        string $identity,
        string|null $writeDiagnostic = null,
        string|null $worktreeDiagnostic = null,
    ): void {
        if (! $this->awaits($operation, $generation)) {
            return;
        }

        if ($this->hasDifferentSourceIdentity($identity)) {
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
    public function validateAgain(): void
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
        if ($this->hasDifferentStatus($status)) {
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

    /**
     * Whether the folder is ready for work.
     */
    public function isReady(): bool
    {
        return $this->status === ProjectFolderStatus::Ready;
    }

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

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProjectFolderResource
    {
        return ProjectFolderResource::from($this);
    }

    /**
     * The folder as a workspace an agent works in, directly or in its own linked worktree.
     */
    public function resolveWorkspace(WorkspaceMode $mode): ProjectWorkspace
    {
        return new ProjectWorkspace($this->project_id, $this->id, $mode);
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

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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

        if ($this->refusesWorktreeMode($mode)) {
            throw ProjectFolderRefused::worktreesNotOffered((string) $this->worktree_diagnostic);
        }
    }

    // ----------[ Internals ]----------

    private function prepareFolder(Project $project, string $export): void
    {
        $this->project_id = $project->id;
        $this->export_id = $export;
        $this->generation = 1;
        $this->operation_id = strtolower((string) Str::ulid());
        $this->status = ProjectFolderStatus::Preparing;
    }

    private function markVerified(string $identity, string|null $writeDiagnostic = null, string|null $worktreeDiagnostic = null): void
    {
        $this->source_identity = $identity;
        $this->diagnostic = null;
        $this->allows_direct_write = $writeDiagnostic === null;
        $this->write_diagnostic = $writeDiagnostic;
        $this->allows_worktrees = $worktreeDiagnostic === null;
        $this->worktree_diagnostic = $worktreeDiagnostic;
        $this->status = ProjectFolderStatus::Ready;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope]
    protected function forProjects(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->whereIn('project_id', $flatIds);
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
     * The folders of the owner's project; a folder always belongs to one project, so Global keeps none.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function inProject(Builder $query, ProjectOwner $owner): void
    {
        if ($owner->isGlobal()) {
            $query->whereKey([]);

            return;
        }

        $query->where('project_id', $owner->projectId());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function forProject(Builder $query, string $projectId): void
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
    #[Scope, ResolverNarrowing]
    protected function ofExport(Builder $query, string $export): void
    {
        $query->where('export_id', $export);
    }

    private function hasDifferentStatus(ProjectFolderStatus $status): bool
    {
        return $this->status !== $status;
    }

    /** @phpstan-assert-if-true !=null $this->source_identity */
    private function hasDifferentSourceIdentity(string $identity): bool
    {
        return $this->source_identity !== null && $this->source_identity !== $identity;
    }

    private function refusesWorktreeMode(WorkspaceMode $mode): bool
    {
        return $mode === WorkspaceMode::Worktree && ! $this->allows_worktrees;
    }
}
