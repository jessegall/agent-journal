<?php

declare(strict_types=1);

namespace App\Agents\Commands\CheckSignIn;

use App\Agents\Drivers\Setup\DriverProfileRegistry;
use App\Agents\Drivers\Work\RuntimeStarts;
use App\Agents\Exceptions\ProbeFailed;
use App\Bus\Contracts\CommandHandler;
use App\Models\Hosts\HostProcess;
use App\Sessions\Enums\StartRefusalReason;
use App\Sessions\StartHeartbeats;
use App\Time\Contracts\ServerClock;
use Generator;

final readonly class CheckSignInHandler implements CommandHandler
{
    public function __construct(
        private DriverProfileRegistry $profiles,
        private StartHeartbeats $heartbeats,
        private ServerClock $clock,
        private RuntimeStarts $headless,
    ) {}

    /**
     * @return Generator<int, mixed, mixed, void>
     */
    public function handle(CheckSignInCommand $command): Generator
    {
        $process = HostProcess::query()->withRuntime()->whereKey($command->processId)->sole();
        $start = $process->sessionProcess()->lockForUpdate()->sole();
        $runtime = $process->runtime;

        $folder = $this->headless->signInFolderOf($runtime, $start);
        $profile = $this->profiles->of($runtime);
        $refusal = $runtime->executablePlace()->usesMachineLogin()
            ? StartRefusalReason::NotSignedInOnMachine
            : StartRefusalReason::NotSignedIn;

        // A probe that never ran printed nothing to judge: the start is refused with why it did not run, as the
        // build probe's is, never as an account that is not signed in.
        $step = function () use ($process, $profile, $command, $folder, $start, $refusal): void {
            if ($process->isLost()) {
                throw ProbeFailed::of($process, $profile->family());
            }

            if (! $profile->hasAcceptedSignIn($command->printed, $folder)) {
                $this->heartbeats->refuseStart($start, $refusal->explanation());

                return;
            }

            // What the proven start runs opens once the proof is committed (OpenWhatAProvenStartRuns), in commands
            // whose refusal can refuse the start.
            $process->runtime->proveStart($this->clock->now());
        };

        yield from $this->heartbeats->continueStart($start, $step);
    }
}
