<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\ActorNameSourceProvider;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\NothingToSearch;
use Override;

/**
 * A test domain that requires the test domain and offers names of actors, of which it has none.
 */
final readonly class BoxLabelsDomain implements ActorNameSourceProvider, Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return 'Box labels';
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
     * The labels need the boxes they name.
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                TestDomain::class,
            ],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function api(): string
    {
        return TestDomainApi::class;
    }

    /**
     * No handlers.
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

    /**
     * No names.
     */
    #[Override]
    public function actorNameSources(): array
    {
        return [];
    }
}
