<?php

declare(strict_types=1);

namespace Domain\Actors\Models;

use App\Engine\Actors\Contracts\Actor as ActorContract;
use App\Engine\Domains\RootModel;
use Domain\Actors\Events\ActorCreated;
use Domain\Actors\Resources\ActorResource;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;

/**
 * Someone who acts, named by its id: the root of the Actors domain.
 *
 * @property string $id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withId(string $id)
 *
 * @mixin \Eloquent
 */
#[Table('actors')]
final class Actor extends RootModel implements ActorContract
{
    // ----------[ Constructors ]----------

    /**
     * A new actor.
     */
    public static function create(): self
    {
        $actor = new self();
        $actor->save();
        $actor->raise(new ActorCreated($actor->getKey()));

        return $actor;
    }

    // ----------[ Getters ]----------

    public function getKey(): string
    {
        return (string) parent::getKey();
    }

    public function asResource(): ActorResource
    {
        return ActorResource::from($this);
    }
}
