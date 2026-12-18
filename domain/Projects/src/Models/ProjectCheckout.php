<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Data\PreparedCheckoutData;
use Domain\Projects\Dto\CheckoutPlacement;
use Domain\Projects\Enums\CheckoutRole;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutConfirmed;
use Domain\Projects\Events\ProjectCheckoutCreated;
use Domain\Projects\Events\ProjectCheckoutEnded;
use Domain\Projects\Events\ProjectCheckoutFailed;
use Domain\Projects\Models\Concerns\Api\ProjectCheckoutRelationApi;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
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
 * @property-read ClearableOption<string> $start_commit
 * @property-write string|Option<string> $start_commit
 * @property-read ClearableOption<string> $branch
 * @property-write string|Option<string> $branch
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property CheckoutRole $role
 * @property-read ClearableOption<string> $shared_from_id
 * @property-write string|Option<string> $shared_from_id
 * @property-read ClearableOption<string> $occurrence
 * @property-write string|Option<string> $occurrence
 * @property-read ClearableOption<string> $assignment_inbox_id
 * @property-write string|Option<string> $assignment_inbox_id
 * @property-read Inbox|null $assignmentInbox
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> activeOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forAssignment(string $inboxId)
 * @method static \App\Engine\Domains\ModelQuery<static> forOperation(string $operationId)
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notEnded()
 * @method static \App\Engine\Domains\ModelQuery<static> notShared()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> sharedForOccurrence(string $actorId, string $occurrence)
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Projects\Enums\ProjectCheckoutStatus $status)
 *
 * @mixin \Eloquent
 */
#[Table('project_checkouts')]
final class ProjectCheckout extends RootModel
{
    use BelongsToOneActor;
    use ProjectCheckoutRelationApi;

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

        $checkout->fillFromData($data);

        $checkout->storage_id = $storage->id;
        $checkout->source_id = $source->id;
        $checkout->operation_id = $operation->id;
        $checkout->generation = $storage->generation;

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
    public static function createShare(Actor $child, ProjectCheckout $owner, CheckoutPlacement $placement): self
    {
        $project = $owner->project;
        $checkout = new self();

        $checkout->setProject($project);
        $checkout->setActor($child);

        $checkout->fillFromData($placement);

        $checkout->shared_from_id = $owner->id;
        $checkout->mode = $owner->mode;
        $checkout->status = $owner->status;
        $checkout->storage_id = $owner->storage_id;
        $checkout->source_id = $owner->source_id;
        $checkout->operation_id = $owner->operation_id;
        $checkout->generation = $owner->generation;
        $checkout->start_commit = $owner->start_commit;
        $checkout->branch = $owner->branch;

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

        $this->fillColumnsFrom($data, 'branch');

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
     * Marks the checkout failed when the work that prepared it failed.
     */
    public function fail(Project $project): void
    {
        $this->status = ProjectCheckoutStatus::Failed;

        $this->save();

        $this->raise(new ProjectCheckoutFailed($project->id, $project->number, $this->id));
    }

    /**
     * Links the checkout to the inbox of the journal subagent's assignment it was made for.
     */
    public function linkAssignment(InboxResource $inbox): void
    {
        $this->setAssignmentInbox($inbox);

        $this->save();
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
     * The digest of what a run of the checkout mounts: the storage at its generation and the source it was made from.
     */
    public function mountDigest(): string
    {
        $mounted = implode('|', [$this->storage_id, $this->generation, $this->source_id, $this->mode->value]);

        return hash('sha256', $mounted);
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

    // ----------[ Scopes ]----------

    /**
     * The checkout the actor has now, in whichever project.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function activeOf(Builder $query, string $actorId): void
    {
        $query->forActor($actorId)->where('status', '<>', ProjectCheckoutStatus::Ended);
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
}
