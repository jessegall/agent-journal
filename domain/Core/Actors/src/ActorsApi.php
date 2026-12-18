<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Database\Eloquent\Collection;

/**
 * The reads and writes of the Actors domain.
 */
final readonly class ActorsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the actor with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<Actor>
     */
    public function find(string $id): Option
    {
        return Actor::findById($id);
    }

    /**
     * Returns the actor with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Actor
    {
        return Actor::query()->findOrFail($id);
    }

    /**
     * The actors with these ids, fetched together.
     *
     * @param  list<string>  $ids
     * @return Collection<int, Actor>
     */
    public function findMany(array $ids): Collection
    {
        return Actor::query()->findMany($ids);
    }

    // ----------[ Writes ]----------

    /**
     * Creates the actor's record.
     */
    public function create(): ActorResource
    {
        return $this->commands->dispatch(new CreateActorCommand());
    }

    /**
     * Gives an actor the name it goes by.
     */
    public function update(string $actorId, UpdateActorData $data): ActorResource
    {
        return $this->commands->dispatch(new UpdateActorCommand($actorId, $data));
    }
}
