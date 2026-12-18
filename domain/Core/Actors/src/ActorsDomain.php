<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Actors\Contracts\ActorSourceProvider;
use App\Engine\Domains\Contracts\CoreDomain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Scripting\Contracts\ScriptScopeProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Domain\Core\Actors\Commands\CreateActor\CreateActorCommand;
use Domain\Core\Actors\Commands\UpdateActor\UpdateActorCommand;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Actors\Scripting\AgentScope;
use Domain\Core\Actors\Scripting\AnyScope;
use Domain\Core\Actors\Scripting\MeScope;
use Domain\Core\Actors\Scripting\UserScope;
use Domain\Core\Actors\Support\ActorsNameSource;
use Override;

/**
 * The Actors domain: who acts.
 */
final readonly class ActorsDomain implements ActorNameSourceProvider, ActorSourceProvider, CoreDomain, ScriptScopeProvider
{
    #[Override]
    public function title(): string
    {
        return __('actors.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('actors.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return ActorsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateActorCommand::class,
            UpdateActorCommand::class,
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'actor' => Actor::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function actorNameSources(): array
    {
        return [
            ActorsNameSource::class,
        ];
    }

    #[Override]
    public function actorSources(): array
    {
        return [
            ActorsApi::class,
        ];
    }

    #[Override]
    public function scriptScopes(): array
    {
        return [
            AgentScope::class,
            UserScope::class,
            MeScope::class,
            AnyScope::class,
        ];
    }
}
