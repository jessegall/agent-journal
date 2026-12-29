<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\ReturnUnbegunTask\ReturnUnbegunTaskCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes back a task that was handed to an agent that began no turn for it in a few minutes.
 */
final class ReturnUnbegunTask implements Job, ShouldQueue
{
    use Queueable;

    /**
     * How long an agent has to begin its turn.
     */
    public const int MINUTES = 5;

    public readonly CarbonImmutable $handedAt;

    public function __construct(
        public readonly string $taskId,
        public readonly string $actorId,
        public readonly int $holderRevision,
    ) {
        $this->handedAt = CarbonImmutable::now();

        $this->delay($this->handedAt->addMinutes(self::MINUTES));
    }

    /**
     * Takes it back when no run of the agent changed since it was handed out.
     */
    public function handle(DriverRunStore $runs, CommandBus $commands): void
    {
        if (CarbonImmutable::now()->lessThan($this->handedAt->addMinutes(self::MINUTES))) {
            return;
        }

        $hasBegun = $runs->findFirst(DriverRunFilters::newestOfActors([$this->actorId]))
            ->filter(fn (DriverRunContract $run): bool => $run->updatedAt->greaterThanOrEqualTo($this->handedAt))
            ->isDefined();

        if (! $hasBegun) {
            $commands->dispatch(new ReturnUnbegunTaskCommand($this->taskId, $this->actorId, $this->holderRevision));
        }
    }
}
