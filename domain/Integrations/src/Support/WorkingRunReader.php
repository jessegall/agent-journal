<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the run that work belongs to.
 */
#[Scoped]
final readonly class WorkingRunReader
{
    public function __construct(private DriverRunStore $runs, private CurrentRun $current) {}

    /**
     * The run the work is called from; none for a user.
     *
     * @return Option<DriverRunContract>
     */
    public function callingRun(): Option
    {
        return $this->current->origin()
            ->flatMap(fn (RunOrigin $origin): Option => $this->runs->findById($origin->runId));
    }

    /**
     * Everything the run counts for that the work is called from, what it began with first; nothing for a user.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return $this->callingRun()->map(static fn (DriverRunContract $run): array => $run->subjects())->getOrElse([]);
    }

    /**
     * The open run of the agent, or else its last one; none for an agent that never ran.
     *
     * @param  string  $actorId
     * @return Option<DriverRunContract>
     */
    public function lastRunOf(string $actorId): Option
    {
        $filters = DriverRunFilters::byActors($actorId);

        $open = $this->runs->findFirst($filters->open());

        if ($open->isDefined()) {
            return $open;
        }

        return $this->runs->findFirst($filters);
    }
}
