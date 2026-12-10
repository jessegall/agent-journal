<?php

declare(strict_types=1);

namespace Domain\Actors;

use App\Engine\Actors\Contracts\Actor as ActorContract;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Actors\Models\Actor;
use Domain\Actors\Resources\ActorResource;
use PhpOption\Option;

/**
 * The way into the Actors domain: its reads and writes, for pages, tools, listeners, states and other domains.
 */
final readonly class ActorsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the actor with the id, if there is one.
     *
     * @return Option<Actor>
     */
    public function find(string $id): Option
    {
        return Actor::findById($id);
    }

    /**
     * Gives the actor with the id, refusing when there is none.
     */
    public function findOrFail(string $id): Actor
    {
        return Actor::query()->withId($id)->firstOrFail();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the actor's record.
     */
    public function create(ActorContract $actor): ActorResource
    {
        return $this->commands->dispatch(new CreateActorCommand($actor->getKey()));
    }
}
