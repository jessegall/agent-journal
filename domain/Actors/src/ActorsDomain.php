<?php

declare(strict_types=1);

namespace Domain\Actors;

use App\Engine\Actors\Contracts\Actor as ActorContract;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Domain\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Actors\Commands\CreateActor\CreateActorHandler;
use Domain\Actors\Models\Actor;
use Domain\Actors\Resources\ActorResource;
use PhpOption\Option;

/**
 * The Actors domain: who acts. The one way in for every other part.
 */
final readonly class ActorsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [CreateActorHandler::class];
    }

    public function mcpTools(): array
    {
        return [];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [];
    }

    public function recordTypes(): array
    {
        return ['actor' => Actor::class];
    }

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

    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
