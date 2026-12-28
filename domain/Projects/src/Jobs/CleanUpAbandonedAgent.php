<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\CleanUp\AgentCleaner;
use App\Engine\Drivers\CleanUp\Exceptions\CleanUpRefused;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Cleans up after one agent nobody comes back to, so a copy that is slow or cannot be read costs only its own job.
 */
final class CleanUpAbandonedAgent implements BusMessage, ShouldBeUnique, ShouldQueue
{
    public string $connection = 'long';

    public int $tries = 1;

    /**
     * How long, in seconds, the job of a killed worker holds back the next one.
     */
    public int $uniqueFor = 1830;

    public function __construct(public readonly string $actorId) {}

    /**
     * One look at the same agent at a time.
     */
    public function uniqueId(): string
    {
        return $this->actorId;
    }

    /**
     * Cleans up once nothing keeps the agent.
     */
    public function handle(AgentCleaner $cleaner): void
    {
        try {
            $cleaner->cleanUp($this->actorId);
        } catch (CleanUpRefused) {
            // Its copy still holds work, so it stays until a later round finds none.
        }
    }
}
