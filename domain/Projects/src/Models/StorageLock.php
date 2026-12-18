<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Events\StorageLockCreated;
use Domain\Projects\Events\StorageLockDeleted;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Models\Concerns\Api\StorageLockRelationApi;
use Domain\Projects\Resources\StorageLockResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * An actor that writes in a project's folder now, with the folder's path and identity as they were when it began.
 *
 * @property string $id
 * @property string $project_id
 * @property string $storage_id
 * @property string $actor_id
 * @property string $holder_name
 * @property string $location
 * @property-read ClearableOption<string> $identity
 * @property-write string|Option<string> $identity
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> heldByOthersThan(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> heldNear(string $location, \App\Engine\Options\Option<string> $identity)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onStorage(string $storageId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('storage_locks')]
final class StorageLock extends RootModel
{
    use BelongsToOneActor;
    use StorageLockRelationApi;

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'identity' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The actor's lock on the folder, refused while another actor holds one of these.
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
        $project->assertNoBackupRunningOn($storage);

        self::assertNotHeldByOthersNear($storage, $actor->getKey());

        $lock = new self();

        $lock->setActor($actor);

        $lock->fillFromData($data);

        $lock->project_id = $storage->project_id;
        $lock->storage_id = $storage->id;

        $lock->location = $storage->location;
        $lock->identity = $storage->identity;

        $lock->save();

        $lock->raise(new StorageLockCreated($lock->id, $lock->storage_id, $lock->actor_id));

        return $lock;
    }

    // ----------[ Mutations ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new StorageLockDeleted($this->id, $this->storage_id, $this->actor_id));

        return $deleted;
    }

    // ----------[ Relations ]----------

    /**
     * The project of the storage lock.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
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

    // ----------[ Asserts ]----------

    /**
     * Refuses the folder while another actor holds a lock on it, a folder around it or one inside it, naming who writes
     * there.
     */
    public static function assertNotHeldByOthersNear(ProjectStorage $storage, string $actorId): void
    {
        foreach (self::query()->heldNear($storage->location, $storage->identity)->get() as $lock) {
            $isHeldByAnother = $lock->actor_id !== $actorId;

            if ($isHeldByAnother) {
                throw ProjectRefused::folderLockedBy($lock->holder_name);
            }
        }
    }

    /**
     * Refuses while any agent writes in the folder, a folder around it or one inside it, naming the first that does.
     */
    public static function assertNoneHeldNear(ProjectStorage $storage): void
    {
        foreach (self::query()->heldNear($storage->location, $storage->identity)->get() as $lock) {
            throw ProjectRefused::folderLockedBy($lock->holder_name);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The folders the path lies in, from the root down: /a and /a/b for /a/b/c.
     *
     * @param  string  $location
     * @return list<string>
     */
    private static function foldersAround(string $location): array
    {
        $names = array_values(
            array_filter(
                explode('/', $location),
                static fn (string $name): bool => Option::fromText($name)->isDefined(),
            ),
        );

        $folders = [];

        foreach (array_keys(array_slice($names, 1)) as $depth) {
            $folders[] = '/'.implode('/', array_slice($names, 0, $depth + 1));
        }

        return $folders;
    }

    // ----------[ Scopes ]----------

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
     * Keeps the locks on the project's folders.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the locks on the storage.
     *
     * @param  Builder<self>  $query
     * @param  string  $storageId
     */
    #[Scope]
    protected function onStorage(Builder $query, string $storageId): void
    {
        $query->where('storage_id', $storageId);
    }

    /**
     * Keeps the locks on the folder at the path, on a folder around it or inside it, and on a folder with the same
     * identity, which is the same folder reached by another path.
     *
     * @param  Builder<self>  $query
     * @param  string  $location
     * @param  Option<string>  $identity
     */
    #[Scope]
    protected function heldNear(Builder $query, string $location, Option $identity = new None()): void
    {
        $paths = [
            $location,
            ...self::foldersAround($location),
        ];

        $insidePattern = addcslashes($location, '\\%_').'/%';

        $query->where(static function (Builder $near) use ($paths, $insidePattern, $identity): void {
            $near->whereIn('location', $paths)->orWhereLike('location', $insidePattern);

            foreach ($identity as $known) {
                $near->orWhere('identity', $known);
            }
        });
    }
}
