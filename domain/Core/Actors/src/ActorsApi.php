<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use PhpOption\Option;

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

    /**
     * The UpdateActorCommand for a caller to yield in its own batch.
     *
     * @param  string  $namedActorId
     * @param  UpdateActorData  $data
     * @return UpdateActorCommand
     */
    public function updateActorCommand(string $namedActorId, UpdateActorData $data): UpdateActorCommand
    {
        return new UpdateActorCommand($namedActorId, $data);
    }

    /**
     * The CreateActorCommand for a caller to yield in its own batch.
     *
     * @return CreateActorCommand
     */
    public function createActorCommand(): CreateActorCommand
    {
        return new CreateActorCommand();
    }
}
