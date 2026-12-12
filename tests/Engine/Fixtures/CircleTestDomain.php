<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;

/**
 * A domain of the circle tests that registers nothing but the domains it requires.
 */
abstract readonly class CircleTestDomain implements Domain
{
    /**
     * No handlers.
     */
    public function api(): string
    {
        return TestDomainApi::class;
    }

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

    public function childPages(): array
    {
        return [];
    }
}
