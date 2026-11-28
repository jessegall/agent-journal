<?php

declare(strict_types=1);

namespace App\Hosts\Commands\UpgradeIdleHost;

use App\Bus\Contracts\CommandHandler;
use App\Hosts\HostInstructionPlacement;
use App\Hosts\HostUpgradePlans;

/**
 * Locks the host as an ordering host, refuses one that cannot take the release or is not idle, then awaits the
 * upgrade and signs its instruction; two requests and a process open meet under the one host lock.
 */
final readonly class UpgradeIdleHostHandler implements CommandHandler
{
    public function __construct(
        private HostInstructionPlacement $placement,
        private HostUpgradePlans $plans,
    ) {}

    public function handle(UpgradeIdleHostCommand $command): string
    {
        $host = $this->placement->orderingHost($command->hostId);
        $this->plans->assertCanUpgrade($host, $command->release);
        $host->assertIdleUpgrade();

        $host->awaitUpgrade($command->release);

        return $this->plans->instruct($host, $command->release);
    }
}
