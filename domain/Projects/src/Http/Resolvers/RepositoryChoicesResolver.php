<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Projects\Contracts\RepositoryListSource;
use Domain\Projects\Data\RepositoryChoicesData;
use Override;

/**
 * The repositories the viewer can choose for a new project, from every domain that lists some.
 *
 * @implements PageResolver<RepositoryChoicesData>
 */
final readonly class RepositoryChoicesResolver implements PageResolver
{
    public function __construct(private Journal $journal, private CurrentActor $current) {}

    /**
     * The broadcasts after which a list that was still read is there.
     *
     * @return list<string>
     */
    public function events(): array
    {
        $events = [];
        $viewer = $this->current->actor();

        foreach ($this->journal->extensions()->implementing(RepositoryListSource::class)->make() as $source) {
            array_push($events, ...$source->eventsFor($viewer));
        }

        return $events;
    }

    /**
     * The repositories, with why a list could not be read.
     */
    #[Override]
    public function resolve(): RepositoryChoicesData
    {
        $found = new RepositoryChoicesData();
        $viewer = $this->current->actor();

        foreach ($this->journal->extensions()->implementing(RepositoryListSource::class)->make() as $source) {
            $found = $found->joinedWith($source->repositoriesFor($viewer));
        }

        return $found;
    }
}
