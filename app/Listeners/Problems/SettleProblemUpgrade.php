<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Connections\HostReleaseRecorded;
use App\Models\Problems\Problem;
use App\Problems\Enums\ProblemStatus;
use Carbon\CarbonImmutable;

/**
 * Fixes the problem a repair placed once the host's inventory names the release that repair brought, in the
 * inventory's own transaction under the host lock it holds; another instruction or another release settles nothing.
 */
#[InCommandTransaction]
final readonly class SettleProblemUpgrade implements Listener
{
    public function handle(HostReleaseRecorded $event): void
    {
        if ($event->matchedInstructionId === null) {
            return;
        }

        $problem = Problem::findLockedByInstruction($event->matchedInstructionId);

        if ($problem !== null && $problem->matchesRepair($event->hostId, $event->release)) {
            $reason = "The host reported release {$event->release}.";
            $problem->close(ProblemStatus::Fixed, $reason, CarbonImmutable::now());
        }
    }
}
