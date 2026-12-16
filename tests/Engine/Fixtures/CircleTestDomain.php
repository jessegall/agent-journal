<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Override;

/**
 * A domain of the circle tests that registers nothing but the domains it requires.
 */
abstract readonly class CircleTestDomain implements Domain
{
    /**
     * The class name of the fixture.
     */
    #[Override]
    public function title(): string
    {
        return class_basename(static::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return '';
    }

    /**
     * No handlers.
     */
    #[Override]
    public function api(): string
    {
        return TestDomainApi::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function commands(): array
    {
        return [];
    }

    /**
     * No tools.
     */
    #[Override]
    public function tools(): array
    {
        return [];
    }

    /**
     * No listeners.
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * The test domain's migrations folder.
     */
    #[Override]
    public function migrations(): string
    {
        return __DIR__.'/migrations';
    }

    /**
     * No routes.
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * No record types.
     */
    #[Override]
    public function recordTypes(): array
    {
        return [];
    }

    /**
     * Nothing to search.
     */
    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new NothingToSearch();
    }

    /**
     * No settings.
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * No states.
     */
    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * No page in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
