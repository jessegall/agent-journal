<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Models\Actor;

/**
 * The Actors domain: who acts.
 */
final readonly class ActorsDomain implements ActorNameSourceProvider, Domain
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return ActorsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateActorCommand::class,
            UpdateActorCommand::class,
        ];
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
        return [
            'actor' => Actor::class,
        ];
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

    public function actorNameSources(): array
    {
        return [
            ActorsNameSource::class,
        ];
    }

    public function childPages(): array
    {
        return [];
    }
}
