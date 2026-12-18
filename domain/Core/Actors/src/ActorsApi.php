<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Actors\Contracts\ActorSource;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Illuminate\Support\Collection;
use Override;

/**
 * The reads and writes of the Actors domain.
 */
final readonly class ActorsApi implements ActorSource, DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the actor with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<ActorResource>
     */
    #[Override]
    public function find(string $id): Option
    {
        return Actor::findById($id)->map(static fn (Actor $actor): ActorResource => $actor->asResource());
    }

    /**
     * Returns the actor with the id, and fails when there is none.
     */
    public function findOrFail(string $id): ActorResource
    {
        return Actor::query()->findOrFail($id)->asResource();
    }

    /**
     * The actors with these ids, fetched together.
     *
     * @param  list<string>  $ids
     * @return Collection<int, ActorResource>
     */
    public function findMany(array $ids): Collection
    {
        return Actor::query()->findMany($ids)->map(static fn (Actor $actor): ActorResource => $actor->asResource());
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
    public function update(string $actorId, string $name): ActorResource
    {
        $data = UpdateActorData::from(['name' => $name]);

        return $this->commands->dispatch(new UpdateActorCommand($actorId, $data));
    }
}
