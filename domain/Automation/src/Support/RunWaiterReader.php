<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Automation\Contracts\RunWaiterSource;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the actors whose states wait for automation runs.
 */
#[Scoped]
final readonly class RunWaiterReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The actors waiting for any of the given runs.
     *
     * @param  list<string>  $runIds
     * @return list<string>
     */
    public function actorIdsFor(array $runIds): array
    {
        if ($runIds === []) {
            return [];
        }

        $sources = $this->journal->extensions()->implementing(RunWaiterSource::class)->make();
        $actorIds = [];

        foreach ($sources as $source) {
            $actorIds = [...$actorIds, ...$source->actorIdsFor($runIds)];
        }

        return array_values(array_unique($actorIds));
    }
}
