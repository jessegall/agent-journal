<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Domains\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Contracts\RepositoryHostSource;
use Domain\Projects\Dto\ProjectSource;
use Domain\Projects\Dto\RepositoryHost;
use Domain\Projects\Enums\ProjectSourceType;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads at which service a repository stands from what the domains name.
 */
#[Scoped]
final readonly class RepositoryHostReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The repository of the remote at its service; none when no domain names that service.
     *
     * @param  string  $remote
     * @return Option<RepositoryHost>
     */
    public function hostOf(string $remote): Option
    {
        foreach ($this->journal->extensions()->implementing(RepositoryHostSource::class)->make() as $source) {
            $host = $source->hostOf($remote);

            if ($host->isDefined()) {
                return $host;
            }
        }

        return new None();
    }

    /**
     * The repository as a user writes it: as at its service, or else with its host.
     */
    public function nameOf(string $remote): string
    {
        return $this->hostOf($remote)
            ->map(static fn (RepositoryHost $host): string => $host->repository)
            ->getOrElse(ProjectSource::repositoryOf($remote));
    }

    /**
     * The same source with its repository as a user writes it; one that is no repository stays as it is.
     *
     * @param  ProjectSource  $source
     * @param  Option<string>  $remote
     * @return ProjectSource
     */
    public function namedSourceOf(ProjectSource $source, Option $remote = new None()): ProjectSource
    {
        if ($source->type->isNot(ProjectSourceType::Repository)) {
            return $source;
        }

        return new ProjectSource($source->type, $remote->map($this->nameOf(...)));
    }
}
