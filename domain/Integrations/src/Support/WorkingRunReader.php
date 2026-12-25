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
     * The run that asks for the work; none for a user.
     *
     * @return Option<DriverRun>
     */
    public function callingRun(): Option
    {
        return $this->current->origin()
            ->flatMap(static fn (RunOrigin $origin): Option => DriverRun::findById($origin->runId));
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
