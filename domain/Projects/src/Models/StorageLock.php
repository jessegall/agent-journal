<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Events\StorageLockCreated;
use Domain\Projects\Events\StorageLockDeleted;
use Domain\Projects\Events\StorageLockTurnChanged;
use Domain\Projects\Models\Concerns\Api\StorageLockRelationApi;
use Domain\Projects\Resources\StorageLockResource;
use Domain\Projects\Utils\FolderPath;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor that writes in a project's folder now, with the folder's path and identity as they were when it began. Once
 * its turn is over only its commands still write, and another actor may begin a turn beside them.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property string $actor_id
 * @property string $holder_name
 * @property string $location
 * @property ClearableOption<string> $identity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $is_turn_over
 * @property-read Project $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> heldByOthersThan(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> heldNear(ProjectStorage $storage)
 * @method static \App\Engine\Domains\ModelQuery<static> inTurn()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('storage_locks')]
final class StorageLock extends ChildModel
{
    use BelongsToOneActor;
    use StorageLockRelationApi;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_turn_over' => false];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'identity' => ClearableOption::class,
            'is_turn_over' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's lock on the folder, made only by its project.
     *
     * @param  Project  $project
     * @param  ProjectStorage  $storage
     * @param  Actor  $actor
     * @param  CreateStorageLockData  $data
     * @return self
     */
    public static function create(
        Project $project,
        ProjectStorage $storage,
        Actor $actor,
        CreateStorageLockData $data,
    ): self {
        $lock = new self();

        $lock->setProject($project);
        $lock->setActor($actor);

        $lock->fillFromData($data);

        $lock->storage_id = $storage->id;

        $lock->location = $storage->location;
        $lock->identity = $storage->identity;

        $lock->save();

        $lock->raise(new StorageLockCreated($project->id, $lock->id, $lock->storage_id, $lock->actor_id));

        return $lock;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the lock for the commands of the actor alone, as its turn is over.
     */
    public function endTurn(): void
    {
        $this->setTurnOver(true);
    }

    /**
     * Keeps every other actor from a turn in the folder again, as the actor begins one.
     */
    public function beginTurn(): void
    {
        $this->setTurnOver(false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new StorageLockDeleted($this->project_id, $this->id, $this->storage_id, $this->actor_id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The project of the storage lock.
     *
     * @return BelongsTo<Project, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the lock is on the storage's folder, on a folder around it or inside it, or on the same folder reached by
     * another path: what the scope heldNear keeps.
     */
    public function isNear(ProjectStorage $storage): bool
    {
        $held = $this->location.'/';
        $wanted = $storage->location.'/';

        return str_starts_with($held, $wanted)
            || str_starts_with($wanted, $held)
            || $storage->identity->flatMap($this->identity->select(...))->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): StorageLockResource
    {
        return StorageLockResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Keeps whether the turn of the actor is over; a lock that says so already stays as it is.
     */
    private function setTurnOver(bool $isOver): void
    {
        if ($this->is_turn_over === $isOver) {
            return;
        }

        $this->is_turn_over = $isOver;

        $this->save();

        $this->raise(new StorageLockTurnChanged($this->project_id, $this->id, $this->storage_id, $this->actor_id));
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the locks of actors whose turn is not over.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inTurn(Builder $query): void
    {
        $query->where('is_turn_over', false);
    }

    /**
     * Keeps the locks of the actor.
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
     * Keeps the locks other actors hold.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function heldByOthersThan(Builder $query, string $actorId): void
    {
        $query->where('actor_id', '!=', $actorId);
    }

    /**
     * Keeps the locks on the storage's folder, on a folder around it or inside it, and on a folder with the same
     * identity, which is the same folder reached by another path.
     *
     * @param  Builder<self>  $query
     * @param  ProjectStorage  $storage
     */
    #[Scope]
    protected function heldNear(Builder $query, ProjectStorage $storage): void
    {
        $paths = [$storage->location, ...FolderPath::foldersAround($storage->location)];

        $insidePattern = addcslashes($storage->location, '\\%_').'/%';

        $query->where(static function (Builder $near) use ($paths, $insidePattern, $storage): void {
            $near->whereIn('location', $paths)->orWhereLike('location', $insidePattern);

            foreach ($storage->identity as $known) {
                $near->orWhere('identity', $known);
            }
        });
    }
}
