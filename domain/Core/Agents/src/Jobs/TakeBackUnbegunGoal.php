<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Contracts\SettledGoalSource;
use Domain\Core\Agents\Dto\GoalOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes back a goal that was handed to an agent that began no turn for it in a few minutes.
 */
final class TakeBackUnbegunGoal implements Job, ShouldQueue
{
    use Queueable;

    /**
     * How long an agent has to begin its turn.
     */
    public const int MINUTES = 5;

    public readonly CarbonImmutable $handedAt;

    public function __construct(public readonly GoalOffer $offer)
    {
        $this->handedAt = CarbonImmutable::now();

        $this->delay($this->handedAt->addMinutes(self::MINUTES));
    }

    /**
     * Takes it back when no run of the agent changed since it was handed out.
     */
    public function handle(DriverRunStore $runs, Journal $journal): void
    {
        if (CarbonImmutable::now()->lessThan($this->handedAt->addMinutes(self::MINUTES))) {
            return;
        }

        $hasBegun = $runs->findFirst(DriverRunFilters::newestOfActors([$this->offer->actorId]))
            ->filter(fn (DriverRunContract $run): bool => $run->updatedAt->greaterThanOrEqualTo($this->handedAt))
            ->isDefined();

        if ($hasBegun) {
            return;
        }

        foreach ($journal->extensions()->implementing(SettledGoalSource::class)->make() as $source) {
            if ($source::class === $this->offer->source) {
                $source->takeBackUnbegun(
                    $this->offer->record,
                    $this->offer->actorId,
                    // The grant itself changed the holder once.
                    $this->offer->holderRevision + 1,
                );
            }
        }
    }
}
