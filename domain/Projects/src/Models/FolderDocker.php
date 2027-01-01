<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Data\NoteProjectDockerActorData;
use Domain\Projects\Data\ReleaseProjectDockerData;
use Domain\Projects\Dto\DockerWriter;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Events\ProjectDockerChanged;
use Domain\Projects\Models\Concerns\Api\FolderDockerRelationApi;
use Domain\Projects\Resources\FolderDockerResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One project folder's own Docker: which container holds it now. A folder keeps its store across the writers that come
 * and go.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property string $generation
 * @property ProjectDockerStatus $status
 * @property ClearableOption<string> $writer_id
 * @property ClearableOption<string> $actor_id
 * @property CarbonImmutable $used_at
 * @property int $grant_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $first_actor_id
 * @property bool $has_other_actors
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> afterStore(string $storeId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> heldAndUnusedSince(\Carbon\CarbonImmutable $time)
 * @method static \App\Engine\Domains\ModelQuery<static> heldBy(string $containerId)
 * @method static \App\Engine\Domains\ModelQuery<static> heldByOneOf(list<string> $containerIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withGeneration(string $generation)
 *
 * @mixin \Eloquent
 */
#[Table('project_docker_stores')]
final class FolderDocker extends ChildModel
{
    use BelongsToOneActor;
    use FolderDockerRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => ProjectDockerStatus::Off,
        'grant_version' => 0,
        'writer_id' => None::class,
        'actor_id' => None::class,
        'first_actor_id' => None::class,
        'has_other_actors' => false,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProjectDockerStatus::class,
            'writer_id' => ClearableOption::class,
            'actor_id' => ClearableOption::class,
            'first_actor_id' => ClearableOption::class,
            'has_other_actors' => 'boolean',
            'used_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The Docker store of one generation of the project's folder, held by no container yet.
     */
    public static function create(Project $project, ProjectStorage $storage): self
    {
        $store = new self();

        $store->setProject($project);

        $store->storage_id = $storage->id;
        $store->generation = $storage->generation;
        $store->used_at = CarbonImmutable::now();

        $store->save();

        return $store;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the store to the container of the actor's agent as its live writer, used now.
     */
    public function grantTo(DockerWriter $writer): void
    {
        $this->writer_id = $writer->containerId;

        $this->actor_id = $writer->actorId;

        $this->used_at = CarbonImmutable::now();
        $this->grant_version++;

        $this->changeStatus(ProjectDockerStatus::Running);
    }

    /**
     * Keeps the first actor that used the store, and for good that another one used it or could reach it.
     */
    public function noteActor(NoteProjectDockerActorData $data): void
    {
        $this->has_other_actors = $this->has_other_actors || $this->isAnothersUse($data);
        $this->first_actor_id = $this->first_actor_id->getOrElse($data->actorId);

        $this->save();
    }

    /**
     * Notes that the store was used until now, from which it counts how long it is idle.
     */
    public function noteUse(): void
    {
        $this->used_at = CarbonImmutable::now();

        $this->changeStatus($this->status);
    }

    /**
     * Refuses the store while its folder holds a journal link key; no container holds it.
     */
    public function refuse(): void
    {
        $this->writer_id->clear();
        $this->actor_id->clear();

        $this->changeStatus(ProjectDockerStatus::Refused);
    }

    /**
     * Lets the container go when it holds the store; the store keeps its data.
     */
    public function release(ReleaseProjectDockerData $data): void
    {
        if (! $this->writer_id->isSameAs(Option::fromValue($data->container))) {
            return;
        }

        $this->writer_id->clear();
        $this->actor_id->clear();

        $this->changeStatus(ProjectDockerStatus::Stopped);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the actor is the first that used the store, and no other one did or could.
     */
    public function isOnlyUsedBy(string $actorId): bool
    {
        return ! $this->has_other_actors && $this->first_actor_id->isSameAs(new Some($actorId));
    }

    /**
     * Whether another one used or can reach the store; data that is there before any actor was kept counts too.
     */
    private function isAnothersUse(NoteProjectDockerActorData $data): bool
    {
        return $data->isReachedByOthers
            || $this->first_actor_id->getOrElse($data->actorId) !== $data->actorId
            || ($this->first_actor_id->isEmpty() && $data->hasEarlierData);
    }

    // ----------[ Getters ]----------

    /**
     * The folder generation the store keeps its Docker in.
     */
    public function folder(): DockerStoreFolderData
    {
        return DockerStoreFolderData::from([
            'storageId' => $this->storage_id,
            'generation' => $this->generation,
        ]);
    }

    /**
     * The label of the folder the store belongs to, as the project shows its files.
     */
    public function folderLabel(): string
    {
        return $this->root->getStorage($this->storage_id)->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): FolderDockerResource
    {
        return FolderDockerResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Saves the new state and raises its event.
     */
    private function changeStatus(ProjectDockerStatus $status): void
    {
        $this->status = $status;

        $this->save();

        $this->raise(new ProjectDockerChanged($this->project_id, $this->root->number, $this->id, $this->status));
    }

    // ----------[ Scopes ]----------

    /**
     * The stores the container holds.
     *
     * @param  Builder<self>  $query
     * @param  string  $containerId
     * @return void
     */
    #[Scope]
    protected function heldBy(Builder $query, string $containerId): void
    {
        $query->where('writer_id', $containerId);
    }

    /**
     * The stores one of the containers holds.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $containerIds
     * @return void
     */
    #[Scope]
    protected function heldByOneOf(Builder $query, array $containerIds): void
    {
        $query->whereIn('writer_id', $containerIds);
    }

    /**
     * The stores a container holds that were last used before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     * @return void
     */
    #[Scope]
    protected function heldAndUnusedSince(Builder $query, CarbonImmutable $time): void
    {
        $query->whereNotNull('writer_id')->where('used_at', '<', $time);
    }

    /**
     * Limits the records to those that come after this one.
     *
     * @param  Builder<self>  $query
     * @param  string  $storeId
     */
    #[Scope]
    protected function afterStore(Builder $query, string $storeId): void
    {
        $query->where('id', '>', $storeId);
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
     * Limits the records to those with the generation.
     *
     * @param  Builder<self>  $query
     * @param  string  $generation
     */
    #[Scope]
    protected function withGeneration(Builder $query, string $generation): void
    {
        $query->where('generation', $generation);
    }
}
