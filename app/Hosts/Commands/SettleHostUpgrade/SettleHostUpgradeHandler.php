<?php

declare(strict_types=1);

namespace App\Hosts\Commands\SettleHostUpgrade;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\Enums\HostInstructionStatus;
use App\Models\Hosts\HostInstruction;
use App\Models\Projects\Host;

/**
 * Fails the host's upgrade when the host refused its instruction, with the reason the host gave: the host is locked
 * first and the instruction read again under that lock, and a refusal of an instruction the host no longer awaits
 * changes nothing.
 */
final readonly class SettleHostUpgradeHandler implements CommandHandler
{
    public function handle(SettleHostUpgradeCommand $command): void
    {
        $host = Host::findLocked(HostInstruction::resolveHostIdOf($command->instructionId));
        $instruction = HostInstruction::findLocked($command->instructionId);

        if ($instruction->status !== HostInstructionStatus::Refused) {
            return;
        }

        $reason = $instruction->answer->reason ?? $instruction->refusal?->value;
        $host->failUpgrade($instruction->id, "The host refused the upgrade: {$reason}.");
    }
}
