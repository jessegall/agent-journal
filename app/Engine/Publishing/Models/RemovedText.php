<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Publishing\Data\CreateRemovedTextData;
use App\Engine\Publishing\Resources\RemovedTextResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A text of the agents' files that was removed, and who removed it, so a removal by an agent waits for a user's review.
 *
 * @property string $id
 * @property string $key
 * @property string $actor_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> exceptKeys(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> lastOfEachKey()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> oldestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('removed_texts')]
final class RemovedText extends RootModel
{
    use BelongsToOneActor;

    // ----------[ Constructors ]----------

    /**
     * The removal of a text by the actor.
     */
    public static function create(Actor $actor, CreateRemovedTextData $data): self
    {
        $removed = new self();

        $removed->setActor($actor);
        $removed->fillFromData($data);
        $removed->save();

        return $removed;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): RemovedTextResource
    {
        return RemovedTextResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * The removals in the order they happened.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('id');
    }

    /**
     * The latest removal of each key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastOfEachKey(Builder $query): void
    {
        $query->whereIn('id', self::query()->distinct('key')->select('id')->orderBy('key')->latest('id'));
    }

    /**
     * The removals of keys other than these.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function exceptKeys(Builder $query, array $keys): void
    {
        $query->whereNotIn('key', $keys);
    }
}
