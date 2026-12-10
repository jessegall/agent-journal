<?php

declare(strict_types=1);

namespace Domain\Actors\Models;

use App\Engine\Actors\Contracts\Actor as ActorContract;
use App\Engine\Domains\RootModel;
use Domain\Actors\Events\ActorCreated;
use Domain\Actors\Resources\ActorResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Someone who acts, named by its id: the root of the Actors domain.
 *
 * @property string $id
 */
#[Table('actors')]
final class Actor extends RootModel implements ActorContract
{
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

    public function getKey(): string
    {
        return (string) parent::getKey();
    }

    public function asResource(): ActorResource
    {
        return new ActorResource($this->getKey());
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withId(Builder $query, string $id): void
    {
        $query->whereKey($id);
    }
}
