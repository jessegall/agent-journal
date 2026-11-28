<?php

declare(strict_types=1);

namespace App\Hosts\Commands\InstructHostUpgrade;

use App\Bus\Contracts\CommandHandler;
use App\Connections\PublishedReleases;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\HostUpgradePlans;
use App\Models\Hosts\HostProcess;
use App\Models\Projects\Host;

/**
 * Refuses while a process runs on the host, then makes its upgrade instruction, with the signed manifest and the drivers to
 * seal, and answers the instruction's id.
 */
final readonly class InstructHostUpgradeHandler implements CommandHandler
{
    public function __construct(private HostUpgradePlans $plans, private PublishedReleases $releases) {}

    public function handle(InstructHostUpgradeCommand $command): string
    {
        $host = Host::findLocked($command->hostId);

        if (HostProcess::findLiveOn($host) !== []) {
            throw HostUpgradeRefused::forLiveProcess($host->id);
        }

        return $this->plans->instruct($host, $this->releases->current()->version);
    }
}
