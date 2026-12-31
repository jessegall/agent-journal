<?php

declare(strict_types=1);

namespace Acme\TestLibrary\Shelves\Models;

use Acme\TestLibrary\Shelves\Data\CreateShelfData;
use Acme\TestLibrary\Shelves\Data\ShelfListItemData;
use Acme\TestLibrary\Shelves\Events\ShelfCreated;
use Acme\TestLibrary\Shelves\Events\ShelfDeleted;
use Acme\TestLibrary\Shelves\Events\ShelfEvent;
use Acme\TestLibrary\Shelves\Resources\ShelfResource;
use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A shelf.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $title
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> passingOver(int $count)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('test_library_shelves')]
#[ReloadSignal(ShelfEvent::class)]
final class Shelf extends RootModel implements ListedRecord
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * Creates a shelf of the actor.
     */
    public static function create(Actor $actor, CreateShelfData $data): self
    {
        $shelf = new self();

        $shelf->setActor($actor);
        $shelf->fillFromData($data);
        $shelf->save();
        $shelf->raise(new ShelfCreated($shelf->id));

        return $shelf;
    }

    // ----------[ Mutations ]----------

    /**
     * Deletes the shelf.
     */
    #[Override]
    public function delete(): bool
    {
        $isDeleted = (bool) parent::delete();

        $this->raise(new ShelfDeleted($this->id));

        return $isDeleted;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ShelfResource
    {
        return ShelfResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return ShelfListItemData::fromShelf($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Orders them from the most recently created first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('id');
    }

    /**
     * Leaves out this many from the start.
     *
     * @param  Builder<self>  $query
     * @param  int  $count
     */
    #[Scope]
    protected function passingOver(Builder $query, int $count): void
    {
        $query->offset($count);
    }
}
