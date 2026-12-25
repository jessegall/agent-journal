<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\Contracts\RunningWorkSource;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;

/**
 * The work going on now that an update waits for: every agent that works in a turn, and the work of each domain.
 */
final readonly class RunningWorkReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ActorNameReader $actorNames,
        private Journal $journal,
    ) {}

    /**
     * One line per piece of running work; none while nothing runs.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $actorIds = $this->runs->findMany(DriverRunFilters::all()->inTurn(), new ActorIds());
        $names = array_values($this->actorNames->namesOf($actorIds));
        $lines = array_map(self::agentLineOf(...), $names);

        return [...$lines, ...self::workOf($this->sources())];
    }

    /**
     * One line per piece of work the domains run now; none while they run nothing.
     *
     * @param  list<class-string<Domain>>  $domains
     * @return list<string>
     */
    public function linesOf(array $domains): array
    {
        return self::workOf($this->sources()->ownedBy($domains));
    }

    /**
     * What the domains give to say which work they run.
     *
     * @return ClassSelection<RunningWorkSource>
     */
    private function sources(): ClassSelection
    {
        return $this->journal->extensions()->implementing(RunningWorkSource::class);
    }

    /**
     * One line per piece of work the sources see.
     *
     * @param  ClassSelection<RunningWorkSource>  $sources
     * @return list<string>
     */
    private static function workOf(ClassSelection $sources): array
    {
        $lines = [];

        foreach ($sources->make() as $source) {
            $lines = [...$lines, ...$source->runningWork()];
        }

        return $lines;
    }

    /**
     * The line of an agent that works in a turn now.
     */
    private static function agentLineOf(string $name): string
    {
        return __('core.engine.domains.running_work_reader.agent', ['name' => $name]);
    }
}
