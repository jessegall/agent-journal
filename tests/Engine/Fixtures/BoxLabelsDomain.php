<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;

/**
 * A test domain that requires the test domain and offers names of actors, of which it has none.
 */
final readonly class BoxLabelsDomain implements ActorNameSourceProvider, Domain
{
    /**
     * The labels need the boxes they name.
     */
    public function requires(): array
    {
        return [
            TestDomain::class,
        ];
    }

    public function api(): string
    {
        return TestDomainApi::class;
    }

    /**
     * No handlers.
     */
    public function commands(): array
    {
        return [];
    }

    /**
     * No tools.
     */
    public function mcpTools(): array
    {
        return [];
    }

    /**
     * No listeners.
     */
    public function listeners(): array
    {
        return [];
    }

    /**
     * The test domain's migrations folder.
     */
    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    /**
     * No routes.
     */
    public function routes(): array
    {
        return [];
    }

    /**
     * No record types.
     */
    public function recordTypes(): array
    {
        return [];
    }

    /**
     * Nothing to search.
     */
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    /**
     * No settings.
     */
    public function settings(): array
    {
        return [];
    }

    /**
     * No states.
     */
    public function states(): array
    {
        return [];
    }

    /**
     * No page in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    public function pages(): array
    {
        return [];
    }

    /**
     * No names.
     */
    public function actorNameSources(): array
    {
        return [];
    }
}
