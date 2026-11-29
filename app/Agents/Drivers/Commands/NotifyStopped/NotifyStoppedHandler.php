<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\NotifyStopped;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\AccountUseChanged;
use App\Events\Sessions\SessionStateChanged;
use App\Models\Drivers\DriverSwitch;
use App\Models\Sessions\SessionProcess;
use Generator;

final readonly class NotifyStoppedHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(NotifyStoppedCommand $command): Generator
    {
        $start = SessionProcess::findClaimedBy($command->hostId, $command->startKey);

        if ($start->stopWithProof()) {
            yield new AfterCommit(new AccountUseChanged($start->accountIdentity));

            yield new AfterCommit(new SessionStateChanged($start->session_id));
            $stoppingSwitch = DriverSwitch::findStoppingOf($start->session_id);

            if ($stoppingSwitch !== null) {
                $stoppingSwitch->markStopped();
            }
        }
    }
}
