<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Projects\Enums\FolderMode;
use Domain\Projects\Data\ConfirmProjectCheckoutData;
use Domain\Projects\Data\CreateProjectCheckoutData;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Events\ProjectCheckoutConfirmed;
use Domain\Projects\Events\ProjectCheckoutCreated;
use Domain\Projects\Events\ProjectCheckoutEnded;
use Domain\Projects\Events\ProjectCheckoutFailed;
use Domain\Projects\Exceptions\ProjectRefused;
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
 * @property string $start_commit
 * @property string $branch
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> activeOf(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withStatus(\Domain\Projects\Enums\ProjectCheckoutStatus $status)
 *
 * @mixin \Eloquent
 */
#[Table('project_checkouts')]
final class ProjectCheckout extends RootModel
{
    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'start_commit' => '',
        'branch' => '',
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

        $checkout->fillFromData($data);

        $checkout->project_id = $project->id;
        $checkout->actor_id = $actor->getKey();
        $checkout->storage_id = $storage->id;
        $checkout->source_id = $source->id;
        $checkout->status = ProjectCheckoutStatus::Preparing;
        $checkout->operation_id = $operation->id;
        $checkout->generation = $storage->generation;

        $checkout->save();

        $checkout->raise(
            new ProjectCheckoutCreated($project->id, $project->number, $checkout->id, $checkout->actor_id),
        );

        return $checkout;
    }

    // ----------[ Mutations ]----------

    /**
     * Takes the result of the work that prepared the checkout; the same result again changes nothing, and a result about
     * another operation or an older generation is refused.
     */
    public function confirm(
        Project $project,
        StorageOperation $operation,
        string $generationId,
        ConfirmProjectCheckoutData $data,
    ): void {
        $this->assertResultOf($operation->id, $generationId);

        if ($this->status->is(ProjectCheckoutStatus::Ready)) {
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
     * Marks the checkout failed when the work that prepared it failed.
     */
    public function fail(Project $project): void
    {
        $this->status = ProjectCheckoutStatus::Failed;

        $this->save();

        $this->raise(new ProjectCheckoutFailed($project->id, $project->number, $this->id));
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
     * Whether the actor writes in the project's own folder, which other actors may write in too, rather than in a copy.
     */
    public function isInProjectFolder(): bool
    {
        return $this->mode->is(FolderMode::ProjectFolder);
    }

    // ----------[ Getters ]----------

    /**
     * The checkout for the actor to write in, refused while another actor writes in its folder or one around or inside it.
     *
     * @param  Actor  $writer
     * @param  array<int, StorageLock>  $heldLocks  the locks on the folder, a folder around it or one inside it
     * @return self
     */
    public function writableBy(Actor $writer, array $heldLocks): self
    {
        StorageLock::assertNotHeldByOthers($heldLocks, $writer->getKey());

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectCheckoutResource
    {
        return ProjectCheckoutResource::from($this);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a result about another operation, or about a generation of the storage the checkout no longer waits for.
     */
    private function assertResultOf(string $operationId, string $generationId): void
    {
        $isAnotherResult = $this->operation_id !== $operationId || $this->generation !== $generationId;

        if ($isAnotherResult) {
            throw ProjectRefused::olderCheckoutResult();
        }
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
        $query->where('actor_id', $actorId)->where('status', '<>', ProjectCheckoutStatus::Ended);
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
}
