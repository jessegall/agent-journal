<?php

declare(strict_types=1);

namespace Domain\Actors;

use App\Engine\Actors\Contracts\Actor as ActorContract;
use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Contracts\Domain;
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
    public function __construct(private CommandBus $bus) {}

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

    // ----------[ Reads ]----------

    /**
     * @return Option<Actor>
     */
    public function find(string $key): Option
    {
        return Option::fromValue(Actor::query()->withKey($key)->first());
    }

    public function findOrFail(string $key): Actor
    {
        return Actor::query()->withKey($key)->firstOrFail();
    }

    // ----------[ Writes ]----------

    public function create(ActorContract $actor): ActorResource
    {
        return $this->bus->dispatch(new CreateActorCommand($actor->getKey()));
    }
}
