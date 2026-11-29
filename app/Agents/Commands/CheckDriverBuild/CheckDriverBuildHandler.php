<?php

declare(strict_types=1);

namespace App\Agents\Commands\CheckDriverBuild;

use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Agents\Drivers\Work\RuntimeStarts;
use App\Agents\Exceptions\ProbeFailed;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Hosts\Commands\OpenHostProcess\OpenHostProcessCommand;
use App\Models\Hosts\HostProcess;
use App\Sessions\StartHeartbeats;
use App\Values\HostInstructionSource;
use Generator;

#[AtomicChildren('The sign-in probe opens in the transaction that judged the build, or the start is refused with it.')]
final readonly class CheckDriverBuildHandler implements CommandHandler
{
    public function __construct(
        private DriverProfileRegistry $profiles,
        private StartHeartbeats $heartbeats,
        private RuntimeStarts $headless,
    ) {}

    /**
     * @return Generator<int, OpenHostProcessCommand, mixed, void>
     */
    public function handle(CheckDriverBuildCommand $command): Generator
    {
        $process = HostProcess::query()->withRuntime()->whereKey($command->processId)->sole();
        $start = $process->sessionProcess()->lockForUpdate()->sole();
        $runtime = $process->runtime;

        $step = function () use ($command, $process, $start, $runtime): Generator {
            $profile = $this->profiles->of($runtime);

            if (! $process->hasExitedWell()) {
                throw ProbeFailed::of($process, $profile->family());
            }

            $profile->assertPinnedBuild($command->printed, $runtime->session()->sole()->pinnedBuildOf($profile));
            $probe = $profile->signInProbe($this->headless->startOf($runtime, $start));
            $source = HostInstructionSource::fromJournal();

            yield new OpenHostProcessCommand($process->host_id, $runtime->id, $probe, $source, $start->id);
        };

        yield from $this->heartbeats->continueStart($start, $step);
    }
}
