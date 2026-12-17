<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Contracts\RunningWorkSource;
use App\Engine\Domains\Contracts\RunningWorkSourceProvider;
use App\Engine\Sessions\DriverRunStore;
use Illuminate\Contracts\Container\Container;

/**
 * The work going on now that an update waits for: every agent that works in a turn, and the work of each domain.
 */
final readonly class RunningWorkReader
{
    public function __construct(
        private DriverRunStore $runs,
        private ActorNameReader $actorNames,
        private DomainRegistry $domains,
        private Container $container,
    ) {}

    /**
     * One line per piece of running work; none while nothing runs.
     *
     * @return list<string>
     */
    public function lines(): array
    {
        $actorIds = $this->runs->workingActorIds();
        $names = array_values($this->actorNames->namesOf($actorIds));
        $sources = $this->domains->classesOf(RunningWorkSourceProvider::class, self::sourcesOf(...));
        $lines = array_map(self::agentLineOf(...), $names);

        foreach ($sources as $source) {
            $lines = [
                ...$lines,
                ...$this->sourceOf($source)->runningWork(),
            ];
        }

        return $lines;
    }

    /**
     * One line per piece of work the domains run now; none while they run nothing.
     *
     * @param  list<Domain>  $domains
     * @return list<string>
     */
    public function linesOf(array $domains): array
    {
        $lines = [];

        foreach ($domains as $domain) {
            if ($domain instanceof RunningWorkSourceProvider) {
                foreach (self::sourcesOf($domain) as $source) {
                    $lines = [
                        ...$lines,
                        ...$this->sourceOf($source)->runningWork(),
                    ];
                }
            }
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

    /**
     * The domain's sources of running work.
     *
     * @param  RunningWorkSourceProvider  $domain
     * @return list<class-string<RunningWorkSource>>
     */
    private static function sourcesOf(RunningWorkSourceProvider $domain): array
    {
        return $domain->runningWorkSources();
    }

    /**
     * The source of the class.
     *
     * @param  class-string<RunningWorkSource>  $class
     * @return RunningWorkSource
     */
    private function sourceOf(string $class): RunningWorkSource
    {
        return $this->container->make($class);
    }
}
