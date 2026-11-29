<?php

declare(strict_types=1);

namespace App\Listeners\Problems;

use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Connections\HostUpgradeFailed;
use App\Models\Problems\Problem;

/**
 * Opens the problem a repair placed again when that repair's instruction failed, in the failure's own transaction,
 * with a safe cause; the failure stays out of Fixed for you, and another instruction or release changes nothing.
 */
#[InCommandTransaction]
final readonly class FailProblemUpgrade implements Listener
{
    public function handle(HostUpgradeFailed $event): void
    {
        $problem = Problem::findLockedByInstruction($event->instructionId);

        if ($problem !== null && $problem->matchesRepair($event->hostId, $event->release)) {
            $problem->failRepair("The upgrade to release {$event->release} did not finish: the host refused it, or it "
                .'did not report the new release in time.');
        }
    }
}
