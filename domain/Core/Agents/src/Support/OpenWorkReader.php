<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Core\Agents\Contracts\OpenWorkSource;

/**
 * Reads which agents still have work of any domain, such as a task that is not done, whether they work on it now or not.
 */
final readonly class OpenWorkReader
{
    public function __construct(private Journal $journal) {}

    /**
     * Which of the actors still have work in any domain.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function actorIdsWithOpenWork(array $actorIds): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(OpenWorkSource::class)->make() as $source) {
            $ids = [...$ids, ...$source->actorIdsWithOpenWork($actorIds)];
        }

        return array_values(array_unique($ids));
    }

    /**
     * Which of the actors have work in any domain that waits to be opened.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    public function actorIdsWithAwaitedWork(array $actorIds): array
    {
        $ids = [];

        foreach ($this->journal->extensions()->implementing(OpenWorkSource::class)->make() as $source) {
            $ids = [...$ids, ...$source->actorIdsWithAwaitedWork($actorIds)];
        }

        return array_values(array_unique($ids));
    }
}
