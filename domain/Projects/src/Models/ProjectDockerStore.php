<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Domains\ChildModel;
use Carbon\CarbonImmutable;
use Domain\Projects\Data\DockerStoreFolderData;
use Domain\Projects\Enums\ProjectDockerState;
use Domain\Projects\Events\ProjectDockerChanged;
use Domain\Projects\Resources\ProjectDockerStoreResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * One project folder's own Docker: which container holds it now. A folder keeps its store across the writers that come
 * and go.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property string $generation
 * @property ProjectDockerState $state
 * @property Option<string> $writer_id
 * @property Option<string> $actor_id
 * @property CarbonImmutable $used_at
 * @property int $grant_version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> heldAndUnusedSince(\Carbon\CarbonImmutable $time)
 * @method static \App\Engine\Domains\ModelQuery<static> heldBy(string $containerId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_docker_stores')]
final class ProjectDockerStore extends ChildModel
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'state' => 'off',
        'grant_version' => 0,
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => ProjectDockerState::class,
            'writer_id' => OptionCast::class,
            'actor_id' => OptionCast::class,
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

        $store->project_id = $project->id;
        $store->storage_id = $storage->id;
        $store->generation = $storage->generation;
        $store->writer_id = None::create();
        $store->actor_id = None::create();
        $store->used_at = CarbonImmutable::now();

        $store->save();

        return $store;
    }

    // ----------[ Mutations ]----------

    /**
     * Gives the store to the container of the actor's agent as its live writer, used now.
     */
    public function grantTo(string $containerId, string $actorId): void
    {
        $this->writer_id = new Some($containerId);
        $this->actor_id = new Some($actorId);
        $this->used_at = CarbonImmutable::now();
        $this->grant_version++;

        $this->changeState(ProjectDockerState::Running);
    }

    /**
     * Refuses the store while its folder holds a journal link key; no container holds it.
     */
    public function refuse(): void
    {
        $this->writer_id = None::create();
        $this->actor_id = None::create();

        $this->changeState(ProjectDockerState::Refused);
    }

    /**
     * Lets the container go when it holds the store; the store keeps its data.
     */
    public function release(string $containerId): void
    {
        if ($this->writer_id->getOrElse('') !== $containerId) {
            return;
        }

        $this->writer_id = None::create();
        $this->actor_id = None::create();

        $this->changeState(ProjectDockerState::Stopped);
    }

    // ----------[ Getters ]----------

    /**
     * The folder generation the store keeps its Docker in.
     */
    public function folder(): DockerStoreFolderData
    {
        return DockerStoreFolderData::from(['storageId' => $this->storage_id, 'generation' => $this->generation]);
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
    public function asResource(): ProjectDockerStoreResource
    {
        return ProjectDockerStoreResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Saves the new state and raises its event.
     */
    private function changeState(ProjectDockerState $state): void
    {
        $this->state = $state;

        $this->save();

        $this->raise(new ProjectDockerChanged($this->project_id, $this->root->number, $this->id, $this->state));
    }

    // ----------[ Relations ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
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
}
