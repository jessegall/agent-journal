<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Agents\Drivers\Work\RequestRetries;
use App\Attributes\Listeners\InCommandTransaction;
use App\Contracts\Events\Listener;
use App\Events\Connections\HostInstructionRefused;
use App\Models\Hosts\HostInstruction;
use App\Models\Hosts\HostProcess;
use App\Time\Contracts\ServerClock;

/**
 * A process still waiting to be opened whose open instruction the host refused, or that expired unclaimed, never
 * ran: it is lost with the refusal as its evidence, and the request the open was for is settled by the refusal, so
 * nothing waits.
 */
#[InCommandTransaction]
final readonly class LoseProcessOfRefusedOpening implements Listener
{
    public function __construct(private ServerClock $clock, private RequestRetries $retries) {}

    public function handle(HostInstructionRefused $fact): void
    {
        if (! $fact->type->isOpening() || $fact->processId === null) {
            return;
        }

        $process = HostProcess::findLocked($fact->processId);

        // A process that ran has its open answered by its own end; only a refusal of one that never ran settles it.
        if (! $process->isOrdered()) {
            return;
        }

        $reason = $fact->reason === null ? '' : ", {$fact->reason}";
        $process->lose("the host refused to open it ({$fact->refusal->value}){$reason}", $this->clock->now());
        $this->retries->settleRefusedOpen(HostInstruction::findLocked($fact->instructionId));
    }
}
