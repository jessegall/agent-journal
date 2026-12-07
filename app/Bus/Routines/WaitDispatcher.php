<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use Carbon\CarbonImmutable;

final readonly class WaitDispatcher
{
    public function __construct(private RoutinePayload $payload, private RoutineHistory $history) {}

    public function advance(
        RoutineRun $run,
        RoutineEntry $entry,
        WaitDefinition $wait,
        bool $hasEvidence,
    ): RoutineOutcome {
        return match ($entry->outcome_tag) {
            OutcomeTag::Returned => RoutineOutcome::returned(true),
            OutcomeTag::Thrown => RoutineOutcome::failed('timeout'),
            null => $this->advancePending($run, $entry, $wait, $hasEvidence),
        };
    }

    private function advancePending(
        RoutineRun $run,
        RoutineEntry $entry,
        WaitDefinition $wait,
        bool $hasEvidence,
    ): RoutineOutcome {
        $due = $entry->deadline_at;
        $expired = $due !== null && $due->lessThanOrEqualTo(CarbonImmutable::now());

        $ready = $this->isReady($wait, $expired);
        $provedInTime = $hasEvidence && $ready;

        if ($this->hasExpiredWithoutProof($expired, $wait, $provedInTime)) {
            $this->history->expire($run, $entry);

            return RoutineOutcome::failed('timeout');
        }

        if ($this->shouldKeepWaiting($ready, $entry, $provedInTime)) {
            return RoutineOutcome::pending();
        }

        $result = $this->payload->freeze(['bool'], 1, true);
        $this->history->complete($run, $entry, $result);

        return RoutineOutcome::returned(true);
    }

    private function isReady(WaitDefinition $wait, bool $isDue): bool
    {
        if ($wait->await === null) {
            return $isDue;
        }

        return ($wait->await->ready)();
    }

    private function hasExpiredWithoutProof(
        bool $expired,
        \App\Bus\Routines\WaitDefinition $wait,
        bool $provedInTime,
    ): bool
    {
        return $expired && $wait->await !== null && ! $provedInTime;
    }

    private function shouldKeepWaiting(
        bool $ready,
        \App\Bus\Routines\Models\RoutineEntry $entry,
        bool $provedInTime,
    ): bool
    {
        return ! $ready || ($entry->wasRecentlyCreated && ! $provedInTime);
    }
}
