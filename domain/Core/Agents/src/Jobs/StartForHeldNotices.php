<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Sessions\TurnLock;
use App\Engine\States\ActorState;
use App\Engine\States\Contracts\KnownFrameReader;
use Domain\Core\Agents\States\HeldNoticesState;
use Domain\Core\Agents\Support\OwnerInboxReader;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Tries again to start each agent that still holds a notice it is to be started for, such as after a refusal or a lost job.
 */
#[RunEvery(1)]
final class StartForHeldNotices implements BusMessage, ShouldQueue
{
    /**
     * Puts one start in line for each such agent that runs no turn.
     */
    public function handle(
        KnownFrameReader $frames,
        OwnerInboxReader $ownerInboxes,
        TurnLock $lock,
        Dispatcher $jobs,
    ): void {
        foreach ($frames->batchesOf(HeldNoticesState::class) as $batch) {
            $ready = [];

            foreach ($batch as $actorId => $states) {
                $sources = array_merge(...array_map(self::startingSourcesOf(...), $states));

                if ($sources === [] || $lock->isTaken($actorId)) {
                    continue;
                }

                $ready[$actorId] = $sources[0];
            }

            $inboxes = $ownerInboxes->inboxesAwaiting(array_keys($ready));

            foreach ($inboxes as $actorId => $inboxId) {
                $jobs->dispatch(new StartWithNotice($actorId, $inboxId, $ready[$actorId], isRetriedByRound: true));
            }
        }
    }

    /**
     * The sources the state holds that the agent is to be started for.
     *
     * @param  ActorState  $state
     * @return list<string>
     */
    private static function startingSourcesOf(ActorState $state): array
    {
        if (! $state instanceof HeldNoticesState) {
            return [];
        }

        return $state->startingSources();
    }
}
