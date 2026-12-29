<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Integrations\Contracts\GroupRepositoryCreator;
use Domain\Integrations\Contracts\KeyEnder;
use Domain\Integrations\Contracts\RepositoryCreator;
use Domain\Integrations\Contracts\VersionControl;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Exceptions\RepositoryPublicationRefused;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds a service that keeps repositories by its short name.
 */
#[Scoped]
final readonly class VersionControlFinder
{
    public function __construct(private Journal $journal) {}

    /**
     * The service with the short name; refused for one without repositories.
     */
    public function get(string $provider): VersionControl
    {
        $services = $this->journal->extensions()->implementing(VersionControl::class)->make();

        return array_find($services, static fn (VersionControl $service): bool => $service->key() === $provider)
            ?? throw IntegrationAccountRefused::unavailable();
    }

    /**
     * The service with the short name, to make a repository at; refused for one the journal makes none at.
     */
    public function creatorAt(string $provider): RepositoryCreator
    {
        $service = $this->get($provider);

        throw_unless($service instanceof RepositoryCreator, IntegrationAccountRefused::unavailable());

        return $service;
    }

    /**
     * The service with the short name, to make a repository in a group at; refused for one without groups.
     */
    public function groupCreatorAt(string $provider): GroupRepositoryCreator
    {
        $service = $this->get($provider);

        throw_unless($service instanceof GroupRepositoryCreator, RepositoryPublicationRefused::withoutGroups());

        return $service;
    }

    /**
     * Whether the journal makes repositories in a group at the service with the short name.
     */
    public function createsInGroupsAt(string $provider): bool
    {
        $services = $this->journal->extensions()->implementing(GroupRepositoryCreator::class)->make();

        return array_any($services, static fn (GroupRepositoryCreator $service): bool => $service->key() === $provider);
    }

    /**
     * The service with the short name, to end a key at; refused for one that ends none.
     */
    public function enderAt(string $provider): KeyEnder
    {
        $service = $this->get($provider);

        throw_unless($service instanceof KeyEnder, IntegrationAccountRefused::unavailable());

        return $service;
    }

    /**
     * Whether the service with the short name ends a key when it is asked to.
     */
    public function endsKeysAt(string $provider): bool
    {
        $services = $this->journal->extensions()->implementing(KeyEnder::class)->make();

        return array_any($services, static fn (KeyEnder $service): bool => $service->key() === $provider);
    }

    /**
     * The short names of the services the journal can make a repository at.
     *
     * @return list<string>
     */
    public function creatingProviders(): array
    {
        $services = $this->journal->extensions()->implementing(RepositoryCreator::class)->make();

        return array_map(static fn (RepositoryCreator $service): string => $service->key(), $services);
    }
}
