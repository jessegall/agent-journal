<?php

declare(strict_types=1);

namespace App\Hosts\Commands\UpgradeHost;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Connections\PublishedReleases;
use App\Hosts\Commands\InstructHostUpgrade\InstructHostUpgradeCommand;
use App\Hosts\Commands\StopHostProcess\StopHostProcessCommand;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\Protocol\HostInstructionType;
use App\Models\Hosts\HostProcess;
use App\Models\Projects\Host;
use App\Values\HostInstructionSource;
use Generator;

/**
 * Keeps the release the host waits on, stops each of its live processes, and instructs the upgrade at once when none
 * runs; each child runs from its audited trusted edge.
 */
#[AtomicChildren('The processes stop and the upgrade is instructed with the release the host now awaits.')]
final readonly class UpgradeHostHandler implements CommandHandler
{
    /**
     * How long a stopped process may take to end on its own, and then to be killed.
     */
    private const int STOP_GRACE_MS = 5000;

    private const int STOP_FORCE_MS = 5000;

    public function __construct(private PublishedReleases $releases) {}

    /**
     * @return Generator<int, StopHostProcessCommand|InstructHostUpgradeCommand, mixed, void>
     */
    public function handle(UpgradeHostCommand $command): Generator
    {
        $host = Host::findLocked($command->hostId);
        $published = $this->releases->current()->version;

        if (! $host->carriesOut(HostInstructionType::Upgrade)) {
            throw HostUpgradeRefused::forNoUpgrade($host->id);
        }

        if ($command->release !== $published) {
            throw HostUpgradeRefused::forOtherRelease($command->release, $published);
        }

        $host->awaitUpgrade($command->release);
        $live = HostProcess::findLiveOn($host);

        foreach ($live as $process) {
            $stop = new StopHostProcessCommand(
                $process->id,
                self::STOP_GRACE_MS,
                self::STOP_FORCE_MS,
                HostInstructionSource::fromJournal(),
            );

            yield $stop;
        }

        if ($live === []) {
            yield new InstructHostUpgradeCommand($host->id);
        }
    }
}
