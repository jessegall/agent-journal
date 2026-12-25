<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Models\DriverRun;
use Carbon\CarbonImmutable;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Dto\CheckoutLocation;
use Domain\Projects\Dto\CheckoutStart;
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
 * @property \App\Engine\Options\ClearableOption<string> $start_commit
 * @property \App\Engine\Options\ClearableOption<string> $branch
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property CheckoutRole $role
 * @property \App\Engine\Options\ClearableOption<string> $shared_from_id
 * @property \App\Engine\Options\ClearableOption<string> $occurrence
 * @property \App\Engine\Options\ClearableOption<string> $assignment_inbox_id
 * @property string $source_generation
 * @property CarbonImmutable $chosen_at
 * @property-read Inbox|null $assignmentInbox
 * @property-read \Domain\Projects\Models\Project $project
 * @property-read ProjectCheckout|null $sharedFrom
 * @property-read \Domain\Projects\Models\ProjectStorage $source
 * @property-read \Domain\Projects\Models\ProjectStorage $storage
 * @method static \App\Engine\Domains\ModelQuery<static> activeOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> agentWorktrees()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAssignment(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forOperation(string $operationId)
 * @method static \App\Engine\Domains\ModelQuery<static> forRun(\App\Engine\Sessions\Models\DriverRun $run)
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> mountedBy(\App\Engine\Sessions\Models\DriverRun $run)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notShared()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> separateCopy()
 * @method static \App\Engine\Domains\ModelQuery<static> sharedForOccurrence(string $actorId, string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Projects\Enums\ProjectCheckoutStatus $status)
 * @method static \App\Engine\Domains\ModelQuery<static> worktreesOf(string $storageId)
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
    private const string GENERATION_MARK = '@';

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'start_commit' => Option::NONE,
        'branch' => Option::NONE,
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
            'chosen_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's checkout of the project, in the storage its preparing operation works on, made from the source.
     */
    public static function create(
        Project $project,
        Actor $actor,
        ProjectStorage $source,
        StorageOperation $operation,
        CreateProjectCheckoutData $data,
    ): self {
        $storage = $project->getStorage($operation->storage_id);

        $checkout = new self();

        $checkout->setProject($project);
        $checkout->setActor($actor);

        $checkout->setStorage($storage);
        $checkout->setSource($source);

        $checkout->fillFromData($data);

        $checkout->source_generation = $source->generation;
        $checkout->operation_id = $operation->id;
        $checkout->generation = $storage->generation;
        $checkout->chosen_at = CarbonImmutable::now();

        $checkout->save();

        $checkout->raise(
            new ProjectCheckoutCreated($project->id, $project->number, $checkout->id, $checkout->actor_id),
        );

        return $checkout;
    }

    /**
     * A subagent's share of another actor's checkout: the same storage, source and commit, ready at once, as the owner
     * already prepared it.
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
     * Takes where the prepared checkout starts; one that ended while it was prepared stays ended.
     */
    public function confirm(Project $project, PreparedCheckoutData $data): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->start_commit = $data->commit;

        $this->branch = $data->branch;

        $this->status = ProjectCheckoutStatus::Ready;

        $this->save();

        $this->raise(new ProjectCheckoutConfirmed($project->id, $project->number, $this->id));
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
        $this->status = ProjectCheckoutStatus::Failed;

        $this->save();

        $this->raise(new ProjectCheckoutFailed($project->id, $project->number, $this->id));
    }

    /**
     * Has the checkout prepared again by the operation; refused unless the work before it failed.
     */
    public function restart(Project $project, StorageOperation $operation): void
    {
        $this->assertFailed();

        $this->operation_id = $operation->id;
        $this->status = ProjectCheckoutStatus::Preparing;

        $this->save();

        $this->raise(new ProjectCheckoutRestarted($project->id, $project->number, $this->id));
    }

    /**
     * Links the checkout to the inbox of the journal subagent's assignment it was made for, and to the commit its parent
     * stood on, which it starts from; refused when the parent's folder has no commit yet. Without a parent's folder it
     * starts from the newest commit there is once it is prepared.
     *
     * @param  InboxContract  $inbox
     * @param  Option<CheckoutStart>  $parent
     * @return void
     */
    public function linkAssignment(InboxContract $inbox, Option $parent = new None()): void
    {
        $this->setAssignmentInbox($inbox);

        $this->start_commit = $parent->map(
            static fn (CheckoutStart $start): string => $start->commit->getOrThrow(ProjectRefused::emptyRepository()),
        );

        $this->save();

        $this->raise(new ProjectCheckoutAssigned($this->project_id, $this->project->number, $this->id));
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
     * Whether the actor only reads the checkout, as a journal subagent that does not change files.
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

    // ----------[ Getters ]----------

    /**
     * What a run calls the folder it mounts: the checkout and the generation of its storage.
     */
    public function mountKey(): string
    {
        return $this->id.self::GENERATION_MARK.$this->storage->generation;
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
     * Refuses a checkout that is ready, ended or still being prepared.
     */
    private function assertFailed(): void
    {
        if ($this->status->isNot(ProjectCheckoutStatus::Failed)) {
            throw ProjectRefused::checkoutNotFailed();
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
     * @param  DriverRun  $run
     */
    #[Scope]
    protected function mountedBy(Builder $query, DriverRun $run): void
    {
        $query->whereKey([...$run->folder_key->map(
            Str::before(?, self::GENERATION_MARK),
        )]);
    }

    /**
     * Limits the query to the checkout the run mounted, while it and the files the run mounted are still there.
     *
     * @param  Builder<self>  $query
     * @param  DriverRun  $run
     */
    #[Scope]
    protected function forRun(Builder $query, DriverRun $run): void
    {
        if ($run->folder_key->isEmpty()) {
            $query->whereKey([]);

            return;
        }

        [$checkoutId, $generation] = explode(self::GENERATION_MARK, $run->folder_key->get());

        $query
            ->whereKey($checkoutId)
            ->withStatus(ProjectCheckoutStatus::Ready)
            ->whereHas('storage', static fn (Builder $storage): Builder => $storage->readyAs($generation));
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
     * Limits the query to the checkout of a journal subagent's assignment.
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
     * Limits the records to those of the operation.
     *
     * @param  Builder<self>  $query
     * @param  string  $operationId
     */
    #[Scope]
    protected function forOperation(Builder $query, string $operationId): void
    {
        $query->where('operation_id', $operationId);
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
}
