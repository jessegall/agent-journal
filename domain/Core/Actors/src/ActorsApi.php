<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Actors\Contracts\ActorSource;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Contracts\ActorContract;
use Domain\Core\Actors\Contracts\Actors;
use Domain\Core\Actors\Data\UpdateActorData;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Resources\ActorResource;
use Override;

/**
 * The reads and writes of the actors for other domains.
 */
final readonly class ActorsApi implements Actors, ActorSource
{
    /**
     * @use AccessesResources<Actor, ActorResource, ActorFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function create(): ActorContract
    {
        return $this->commands->dispatch(new CreateActorCommand());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function rename(string $actorId, string $name): void
    {
        $this->commands->dispatch(new UpdateActorCommand($actorId, UpdateActorData::new($name)));
    }

    /**
     * @return ModelQuery<Actor>
     */
    private function records(): ModelQuery
    {
        return Actor::query();
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): ActorFilters
    {
        return ActorFilters::all();
    }
}
