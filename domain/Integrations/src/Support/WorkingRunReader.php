<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;

/**
 * Finds the run that work belongs to.
 */
final readonly class WorkingRunReader
{
    public function __construct(private DriverRunStore $runs, private CurrentRun $current) {}

    /**
     * The run the work is called from; none for a user.
     *
     * @return Option<DriverRun>
     */
    public function callingRun(): Option
    {
        return $this->current->origin()
            ->flatMap(static fn (RunOrigin $origin): Option => DriverRun::findById($origin->runId));
    }

    /**
     * Everything the run counts for that the work is called from, what it began with first; nothing for a user.
     *
     * @return list<string>
     */
    public function subjects(): array
    {
        return $this->callingRun()->map(static fn (DriverRun $run): array => $run->subjects())->getOrElse([]);
    }

    /**
     * The open run of the agent, or else its last one; none for an agent that never ran.
     *
     * @param  string  $actorId
     * @return Option<DriverRun>
     */
    public function lastRunOf(string $actorId): Option
    {
        return $this->runs->openRunOfActor($actorId)->orElse($this->runs->newestRunOf($actorId));
    }
}
