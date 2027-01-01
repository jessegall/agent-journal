<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Events\AgentWaitOverdue;
use Domain\Core\Agents\States\WaitingState;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Reports each wait for a process that ended a while ago, whose agent is still not going on.
 */
#[RunEvery(1)]
final class WakeEndedWaits implements BusMessage, ShouldQueue
{
    /**
     * How long the ordinary word of an end may take before the wait counts as overdue.
     */
    private const int SECONDS_GIVEN = 15;

    /**
     * How long after the end a wait is still reported, so one whose agent cannot start is left after a while.
     */
    private const int MINUTES_TRIED = 15;

    /**
     * Looks at the waits alone: three queries on indexes, and one while no agent waits.
     */
    public function handle(KnownFrameReader $frames, ProcessReader $processes, Dispatcher $events): void
    {
        $waiting = $frames->allHoldersOf(WaitingState::class);

        if ($waiting === []) {
            return;
        }

        /**
         * @var array<string, list<WaitingState>> $states
         */
        $states = $frames->statesLikeEach($waiting, WaitingState::class);
        $processIds = [];

        foreach (array_merge(...array_values($states)) as $state) {
            $processIds[] = $state->processId;
        }

        $now = CarbonImmutable::now();

        $ended = $processes->endedBetween(
            $processIds,
            $now->subMinutes(self::MINUTES_TRIED),
            $now->subSeconds(self::SECONDS_GIVEN),
        );

        foreach ($states as $actorId => $waits) {
            foreach ($waits as $wait) {
                if (in_array($wait->processId, $ended, true)) {
                    $events->dispatch(new AgentWaitOverdue($actorId, $wait->processId));
                }
            }
        }
    }
}
