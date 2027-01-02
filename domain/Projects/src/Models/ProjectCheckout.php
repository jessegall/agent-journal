<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\JournalDto;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Dto\SharedFiles;
use App\Engine\Sessions\Contracts\DriverRunContract;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Dto\CheckoutAssignment;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutAssigned;
use Domain\Projects\Events\ProjectCheckoutChosen;
use Domain\Projects\Events\ProjectCheckoutConfirmed;
use Domain\Projects\Events\ProjectCheckoutCreated;
use Domain\Projects\Events\ProjectCheckoutEnded;
use Domain\Projects\Events\ProjectCheckoutFailed;
use Domain\Projects\Events\ProjectCheckoutRestarted;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\ProjectCheckoutRelationApi;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Support\WorktreeLayout;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * What one actor works in for a project: the project's own folder or a separate copy, the commit it started from and its
 * branch, once the work that prepares it confirms it.
 *
 * @property string $id
 * @property string $project_id
 * @property string $actor_id
 * @property string $storage_id
 * @property string $source_id
 * @property FolderMode $mode
 * @property ProjectCheckoutStatus $status
 * @property string $operation_id
 * @property string $generation
 * @property ClearableOption<string> $start_commit
 * @property ClearableOption<string> $branch
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property CheckoutRole $role
 * @property ClearableOption<string> $shared_from_id
 * @property ClearableOption<string> $occurrence
 * @property ClearableOption<string> $assignment_inbox_id
 * @property string $source_generation
 * @property CarbonImmutable $chosen_at
 * @property bool $is_remote_unread
 * @property bool $has_git_settings
 * @property ClearableOption<string> $settings_generation
 * @property ClearableOption<string> $settings_id
 * @property CarbonImmutable $measure_due_at
 * @property-read Inbox|null $assignmentInbox
 * @property-read Project $project
 * @property-read ProjectCheckout|null $sharedFrom
 * @property-read ProjectStorage $source
 * @property-read ProjectStorage $storage
 *
 * @method static \App\Engine\Domains\ModelQuery<static> activeOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> actorsAfter(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> agentWorktrees()
 * @method static \App\Engine\Domains\ModelQuery<static> dueForMeasurement()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forAssignment(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProjects(list<string> $projectIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(\App\Engine\Sessions\Contracts\DriverRunContract $run)
 * @method static \App\Engine\Domains\ModelQuery<static> forRuns(list<\App\Engine\Sessions\Contracts\DriverRunContract> $runs)
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> inFolderOfOthers()
 * @method static \App\Engine\Domains\ModelQuery<static> inRepositoryOf(ProjectStorage $storage)
 * @method static \App\Engine\Domains\ModelQuery<static> mountedBy(\App\Engine\Sessions\Contracts\DriverRunContract $run)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notShared()
 * @method static \App\Engine\Domains\ModelQuery<static> onBranch()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> separateCopy()
 * @method static \App\Engine\Domains\ModelQuery<static> sharedForOccurrence(string $actorId, string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Projects\Enums\ProjectCheckoutStatus $status)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutGitSettings()
 * @method static \App\Engine\Domains\ModelQuery<static> worktreesOf(string $storageId)
 *
 * @mixin \Eloquent
 */
#[Table('project_checkouts')]
final class ProjectCheckout extends RootModel
{
    use BelongsToOneActor;
    use ProjectCheckoutRelationApi;

    /**
     * What stands between the checkout and the generation in a run's folder key.
     */
    public const string GENERATION_MARK = '@';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'start_commit' => Option::NONE,
        'branch' => Option::NONE,
        'is_remote_unread' => false,
        'has_git_settings' => false,
        'status' => ProjectCheckoutStatus::Preparing,
        'role' => CheckoutRole::Ordinary,
    ];

    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'mode' => FolderMode::class,
            'status' => ProjectCheckoutStatus::class,
            'role' => CheckoutRole::class,
            'shared_from_id' => ClearableOption::class,
            'occurrence' => ClearableOption::class,
            'assignment_inbox_id' => ClearableOption::class,
            'start_commit' => ClearableOption::class,
            'branch' => ClearableOption::class,
            'is_remote_unread' => 'boolean',
            'has_git_settings' => 'boolean',
            'settings_generation' => ClearableOption::class,
            'settings_id' => ClearableOption::class,
            'chosen_at' => 'immutable_datetime',
            'measure_due_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's checkout of the project, in the storage its preparing operation works on, made from the source.
     *
     * @param  Project  $project
     * @param  Actor  $actor
     * @param  ProjectStorage  $source
     * @param  StorageOperation  $operation
     * @param  CreateProjectCheckoutData  $data
     * @param  Option<CheckoutLocation|CheckoutAssignment>  $location  what a child agent has it for
     * @return self
     */
    public static function create(
        Project $project,
        Actor $actor,
        ProjectStorage $source,
        StorageOperation $operation,
        CreateProjectCheckoutData $data,
        Option $location = new None(),
    ): self {
        $storage = $project->getStorage($operation->storage_id);

        $checkout = new self();

        $checkout->setProject($project);
        $checkout->setActor($actor);

        $checkout->setStorage($storage);
        $checkout->setSource($source);

        $checkout->fillFromData($data);

        foreach ($location as $place) {
            $checkout->fillFromData($place);
        }

        $checkout->source_generation = $source->generation;
        $checkout->operation_id = $operation->id;
        $checkout->generation = $storage->generation;
        $checkout->chosen_at = CarbonImmutable::now();
        $checkout->measure_due_at = $checkout->chosen_at;

        $checkout->save();

        $checkout->raise(
            new ProjectCheckoutCreated($project->id, $project->number, $checkout->id, $checkout->actor_id),
        );

        if ($location->filter(
            static fn (JournalDto $place): bool => $place instanceof CheckoutAssignment,
        )->isDefined()) {
            $checkout->raise(new ProjectCheckoutAssigned($project->id, $project->number, $checkout->id));
        }

        return $checkout;
    }

    /**
     * A child agent's share of another actor's checkout: the same storage, source and commit, ready at once, as the
     * owner already prepared it.
     */
    public static function createShare(Actor $child, ProjectCheckout $owner, CheckoutLocation $location): self
    {
        $project = $owner->project;
        $checkout = $owner->replicate();

        $checkout->setActor($child);
        $checkout->fillFromData($location);
        $checkout->setSharedFrom($owner);
        $checkout->save();

        $checkout->raise(
            new ProjectCheckoutCreated($project->id, $project->number, $checkout->id, $checkout->actor_id),
        );

        return $checkout;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes where the prepared checkout starts; one that ended while it was prepared stays ended, and one that was only
     * given its Git settings keeps the start it had.
     */
    public function confirm(Project $project, PreparedCheckoutData $data): void
    {
        if (! $this->isActive()) {
            return;
        }

        if (! $this->wasPrepared()) {
            $this->start_commit = $data->commit;
            $this->branch = $data->branch;
            $this->is_remote_unread = $data->isRemoteUnread;
        }

        $this->has_git_settings = $data->hasGitSettings;
        $this->settings_id = $data->settingsId;
        $this->settings_generation = new Some($this->repositoryStorage()->generation);

        $this->status = ProjectCheckoutStatus::Ready;

        $this->save();

        if ($this->has_git_settings) {
            $this->lookAgainElsewhere();
        }

        $this->raise(new ProjectCheckoutConfirmed($project->id, $project->number, $this->id, $this->actor_id));
    }

    /**
     * Ends the checkout when its actor gets another one; its storage stays.
     */
    public function end(Project $project): void
    {
        $this->status = ProjectCheckoutStatus::Ended;

        $this->save();

        $this->raise(new ProjectCheckoutEnded($project->id, $project->number, $this->id));
    }

    /**
     * Makes this the folder its actor works in from its next turn on; the others it holds stay.
     */
    public function choose(Project $project): void
    {
        $this->assertActive();

        $this->chosen_at = CarbonImmutable::now();

        $this->save();

        $this->raise(new ProjectCheckoutChosen($project->id, $project->number, $this->id));
    }

    /**
     * Marks the checkout failed when the work that prepared it failed.
     */
    public function fail(Project $project): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->status = ProjectCheckoutStatus::Failed;

        $this->save();

        $this->raise(new ProjectCheckoutFailed($project->id, $project->number, $this->id, $this->actor_id));
    }

    /**
     * Has the checkout prepared again by the operation; refused unless the work before it failed or its Git settings are
     * missing.
     */
    public function restart(Project $project, StorageOperation $operation): void
    {
        $this->assertUnprepared();

        $this->operation_id = $operation->id;
        $this->status = ProjectCheckoutStatus::Preparing;

        $this->save();

        $this->raise(new ProjectCheckoutRestarted($project->id, $project->number, $this->id));
    }

    /**
     * Sets when the worktrees of the actors are measured again.
     *
     * @param  list<string>  $actorIds
     * @param  CarbonInterface  $dueAt
     */
    public static function measureAgainAt(array $actorIds, CarbonInterface $dueAt): void
    {
        $worktrees = self::query()->agentWorktrees()->notEnded()->havingOneOf('actor_id', $actorIds);

        $worktrees->toBase()->update(['measure_due_at' => $dueAt]);
    }

    // ----------[ Relations ]----------

    /**
     * The project the checkout is a folder of.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    /**
     * The folder or volume the actor works in.
     *
     * @return BelongsTo<ProjectStorage, $this>
     */
    public function storage(): BelongsTo
    {
        return $this->belongsTo(ProjectStorage::class, 'storage_id');
    }

    /**
     * The folder or volume the checkout was made from, whose repository a worktree shares.
     *
     * @return BelongsTo<ProjectStorage, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ProjectStorage::class, 'source_id');
    }

    /**
     * The checkout whose folder the actor shares, when it has none of its own.
     *
     * @return BelongsTo<ProjectCheckout, $this>
     */
    public function sharedFrom(): BelongsTo
    {
        return $this->belongsTo(ProjectCheckout::class, 'shared_from_id');
    }

    /**
     * The assignment inbox of the project checkout.
     *
     * @return BelongsTo<Inbox, $this>
     */
    public function assignmentInbox(): BelongsTo
    {
        return $this->belongsTo(Inbox::class);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the checkout has not ended.
     */
    public function isActive(): bool
    {
        return $this->status->isNot(ProjectCheckoutStatus::Ended);
    }

    /**
     * Whether the actor only reads the checkout, as a journal child agent that does not change files.
     */
    public function isReadOnly(): bool
    {
        return $this->role->is(CheckoutRole::Reader);
    }

    /**
     * Whether the actor writes in the project's own folder, which other actors may write in too, rather than in a copy.
     */
    public function isInProjectFolder(): bool
    {
        return $this->mode->is(FolderMode::ProjectFolder);
    }

    /**
     * Whether the journal still has to look whether the repository the checkout has now needs Git settings for it.
     */
    public function needsGitSettings(): bool
    {
        return $this->settings_generation->select($this->repositoryStorage()->generation)->isEmpty();
    }

    /**
     * Whether it is a copy only its own actor works in: not the project's folder, and no share of another's copy.
     */
    public function isOwnCopy(): bool
    {
        return $this->mode->isNot(FolderMode::ProjectFolder) && $this->shared_from_id->isEmpty();
    }

    /**
     * Whether this ended worktree has files and no checkout still uses its storage.
     */
    public function isUnusedWorktree(): bool
    {
        return $this->mode->is(FolderMode::Worktree)
            && $this->isOwnCopy()
            && $this->wasPrepared()
            && ! $this->isActive()
            && ! $this->storage->hasActiveCheckouts();
    }

    /**
     * Whether the checkout was ready before, so it has a branch or a commit it started from.
     */
    public function wasPrepared(): bool
    {
        return $this->branch->isDefined();
    }

    /**
     * Whether making its folder failed before there was one, so it holds no work of its agent.
     */
    public function wasNeverMade(): bool
    {
        return $this->status->is(ProjectCheckoutStatus::Failed) && ! $this->wasPrepared();
    }

    // ----------[ Getters ]----------

    /**
     * Where the actor finds the folder in its container: a worktree stands at the path its Git keeps.
     */
    public function containerFolder(): string
    {
        if ($this->mode->is(FolderMode::Worktree)) {
            return WorktreeLayout::folderOf($this->storage_id);
        }

        return ProjectFolderSource::FOLDER;
    }

    /**
     * What the list of moments says of the copy, by the name of who it is for.
     */
    public function momentText(string $name): string
    {
        return $this->branch
            ->map(static fn (string $branch): string => __('projects.page.moments.copy_on_branch', [
                'name' => $name,
                'branch' => $branch,
            ]))
            ->getOrCall(static fn (): string => __('projects.page.moments.copy', ['name' => $name]));
    }

    /**
     * The name of the Git settings this one uses: its own, those of the checkout whose folder it shares, or those all readers
     * of a folder have together.
     */
    public function settingsId(): string
    {
        return $this->settings_id->orElse($this->shared_from_id)->getOrElse($this->id);
    }

    /**
     * What a run calls the folder it mounts: the checkout and the generation of its storage.
     */
    public function mountKey(): string
    {
        return $this->id.self::GENERATION_MARK.$this->storage->generation;
    }

    /**
     * The files other actors find in their folder too: those of the folder it only reads, or those its worktree began
     * with. None for the project's own folder it writes in, and for a separate copy, which also gets files no commit
     * has.
     *
     * @return Option<SharedFiles>
     */
    public function sharedFiles(): Option
    {
        if ($this->isReadOnly()) {
            return new Some(SharedFiles::ofFolder($this->storage_id));
        }

        if ($this->mode->isNot(FolderMode::Worktree)) {
            return new None();
        }

        return $this->start_commit->map(SharedFiles::ofCommit($this->source_id, ?));
    }

    /**
     * The storage whose repository a copy of the checkout starts from: the one a worktree shares, else its own.
     */
    public function repositoryStorage(): ProjectStorage
    {
        if ($this->mode->is(FolderMode::Worktree)) {
            return $this->sharedStorage();
        }

        return $this->storage;
    }

    /**
     * The storage whose repository the worktree shares, refused once it is gone, not ready or replaced.
     */
    public function sharedStorage(): ProjectStorage
    {
        return Option::fromValue($this->source)
            ->filter(fn (ProjectStorage $source): bool => $source->isReadyAs($this->source_generation))
            ->getOrThrow(ProjectRefused::folderChanged());
    }

    /**
     * Why the work that prepared the checkout failed, as it ended; none while it gave no reason.
     *
     * @return Option<string>
     */
    public function failureReason(): Option
    {
        return $this->project->getOperation($this->operation_id)->outcome;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectCheckoutResource
    {
        return ProjectCheckoutResource::from($this);
    }

    /**
     * The checkout the run mounted while it is still there; none, without a look, for a run that mounted no folder.
     *
     * @param  DriverRunContract  $run
     * @return Option<ProjectCheckout>
     */
    public static function findMountedFor(DriverRunContract $run): Option
    {
        if ($run->folderKey->isEmpty()) {
            return new None();
        }

        return self::query()->forRun($run)->option();
    }

    /**
     * The project ids of the runs' ready checkouts, keyed by their exact mount keys.
     *
     * @param  list<DriverRunContract>  $runs
     * @return array<string, string>
     */
    public static function projectIdsByMountOf(array $runs): array
    {
        if ($runs === []) {
            return [];
        }

        $storages = ProjectStorage::queryUnder(Project::query())->select('id', 'generation');

        return self::query()->forRuns($runs)->toBase()
            ->joinSub($storages, 'mounted_storage', 'mounted_storage.id', '=', 'project_checkouts.storage_id')
            ->select('project_checkouts.project_id')
            ->selectRaw(
                'project_checkouts.id || ?::text || mounted_storage.generation as mount_key',
                [self::GENERATION_MARK],
            )
            ->pluck('project_id', 'mount_key')
            ->all();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a checkout that ended.
     */
    private function assertActive(): void
    {
        if (! $this->isActive()) {
            throw ProjectRefused::noCheckout();
        }
    }

    /**
     * Refuses a checkout that has all it needs, ended or is still being prepared.
     */
    private function assertUnprepared(): void
    {
        $lacksSettings = $this->status->is(ProjectCheckoutStatus::Ready) && $this->needsGitSettings();

        if ($this->status->isNot(ProjectCheckoutStatus::Failed) && ! $lacksSettings) {
            throw ProjectRefused::checkoutNotFailed();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Has the journal look again for those that work in the same folder and found no repository there before.
     */
    private function lookAgainElsewhere(): void
    {
        $others = self::query()->inRepositoryOf($this->repositoryStorage())->notEnded()->withoutGitSettings();

        foreach ($others->inPartsById() as $other) {
            $other->settings_generation->clear();

            $other->save();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * The checkouts the actor holds now, the one it works in first: the one chosen last.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function activeOf(Builder $query, string $actorId): void
    {
        $query->forActor($actorId)->notEnded()->orderByDesc('chosen_at')->orderByDesc('id');
    }

    /**
     * The checkouts that work with the repository in the storage: in that folder, or in a worktree of it.
     *
     * @param  Builder<self>  $query
     * @param  ProjectStorage  $storage
     */
    #[Scope]
    protected function inRepositoryOf(Builder $query, ProjectStorage $storage): void
    {
        $query->where(static fn (Builder $either): Builder => $either
            ->where('storage_id', $storage->id)
            ->orWhere('source_id', $storage->id));
    }

    /**
     * The checkouts whose folder had no repository when the journal looked, or that it did not look at yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutGitSettings(Builder $query): void
    {
        $query->where('has_git_settings', false);
    }

    /**
     * Checkouts in this status.
     *
     * @param  Builder<self>  $query
     * @param  ProjectCheckoutStatus  $status
     */
    #[Scope]
    protected function withStatus(Builder $query, ProjectCheckoutStatus $status): void
    {
        $query->where('status', $status);
    }

    /**
     * Limits the query to the checkout the run mounted, also when the run or the checkout ended since.
     *
     * @param  Builder<self>  $query
     * @param  DriverRunContract  $run
     */
    #[Scope]
    protected function mountedBy(Builder $query, DriverRunContract $run): void
    {
        $query->whereKey([...$run->folderKey->map(
            Str::before(?, self::GENERATION_MARK),
        )]);
    }

    /**
     * Limits the query to the checkout the run mounted, while it and the files the run mounted are still there.
     *
     * @param  Builder<self>  $query
     * @param  DriverRunContract  $run
     */
    #[Scope]
    protected function forRun(Builder $query, DriverRunContract $run): void
    {
        if ($run->folderKey->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        [$checkoutId, $generation] = explode(self::GENERATION_MARK, $run->folderKey->get());

        $query
            ->whereKey($checkoutId)
            ->withStatus(ProjectCheckoutStatus::Ready)
            ->whereHas('storage', static fn (Builder $storage): Builder => $storage->readyAs($generation));
    }

    /**
     * Limits the query to the checkouts the runs mounted, each while it and the files the run mounted are still there.
     *
     * @param  Builder<self>  $query
     * @param  list<DriverRunContract>  $runs
     */
    #[Scope]
    protected function forRuns(Builder $query, array $runs): void
    {
        if ($runs === []) {
            $query->whereKey([]);

            return;
        }

        $query->where(self::forAnyRun(?, $runs));
    }

    /**
     * Limits the query to the native child's share for one of its runs.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $occurrence
     */
    #[Scope]
    protected function sharedForOccurrence(Builder $query, string $actorId, string $occurrence): void
    {
        $query->forActor($actorId)->where('occurrence', $occurrence);
    }

    /**
     * Limits the query to the checkouts an operation prepares itself, leaving out the shares of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notShared(Builder $query): void
    {
        $query->whereNull('shared_from_id');
    }

    /**
     * Limits the query to the checkout of a journal child agent's assignment.
     *
     * @param  Builder<self>  $query
     * @param  string  $inboxId
     */
    #[Scope]
    protected function forAssignment(Builder $query, string $inboxId): void
    {
        $query->where('assignment_inbox_id', $inboxId);
    }

    /**
     * Limits the records to those whose status is not ended.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->where('status', '!=', ProjectCheckoutStatus::Ended);
    }

    /**
     * Keeps the checkouts due to be measured, the longest waiting first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueForMeasurement(Builder $query): void
    {
        $query->where('measure_due_at', '<=', CarbonImmutable::now())->orderBy('measure_due_at');
    }

    /**
     * Limits the records to those of the actors that come after this one.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function actorsAfter(Builder $query, string $actorId): void
    {
        $query->where('actor_id', '>', $actorId);
    }

    /**
     * Limits the records to those of the actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * Limits the records to those that are on a branch.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onBranch(Builder $query): void
    {
        $query->whereNotNull('branch');
    }

    /**
     * Limits the records to those of the projects.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $projectIds
     */
    #[Scope]
    protected function forProjects(Builder $query, array $projectIds): void
    {
        $query->whereIn('project_id', $projectIds);
    }

    /**
     * Limits the records to those of the storage.
     *
     * @param  Builder<self>  $query
     * @param  string  $storageId
     */
    #[Scope]
    protected function forStorage(Builder $query, string $storageId): void
    {
        $query->where('storage_id', $storageId);
    }

    /**
     * Limits the records to the worktrees that share the repository of the storage.
     *
     * @param  Builder<self>  $query
     * @param  string  $storageId
     */
    #[Scope]
    protected function worktreesOf(Builder $query, string $storageId): void
    {
        $query->where('mode', FolderMode::Worktree)->where('source_id', $storageId);
    }

    /**
     * Limits the records to those in a folder that others use too: the project folder, or a copy it only shares.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inFolderOfOthers(Builder $query): void
    {
        $query->where(static fn (Builder $held): Builder => $held
            ->where('mode', FolderMode::ProjectFolder)
            ->orWhereNotNull('shared_from_id'));
    }

    /**
     * Limits the records to the worktrees made for one agent, without those it shares with a child of its own.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function agentWorktrees(Builder $query): void
    {
        $query->where('mode', FolderMode::Worktree)->notShared();
    }

    /**
     * Limits the records to those of a separate copy that was made.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function separateCopy(Builder $query): void
    {
        $query->where('mode', FolderMode::SeparateCopy)->where('status', '!=', ProjectCheckoutStatus::Failed);
    }

    /**
     * Narrows the checkouts to those of one of the runs.
     *
     * @param  Builder<self>  $any
     * @param  array<array-key, DriverRunContract>  $runs
     */
    private static function forAnyRun(Builder $any, array $runs): void
    {
        foreach ($runs as $run) {
            $any->orWhere(self::ofRun(?, $run));
        }
    }

    /**
     * Narrows the checkouts to those of the run.
     *
     * @param  Builder<self>  $one
     * @param  DriverRunContract  $run
     */
    private static function ofRun(Builder $one, DriverRunContract $run): void
    {
        $one->forRun($run);
    }
}
