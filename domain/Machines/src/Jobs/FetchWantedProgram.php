<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Starts the fetch of a newly shipped version when Runs processes is in use.
 */
#[Tries(1)]
#[RunEvery(1)]
final readonly class FetchWantedProgram implements BusMessage, ShouldQueue
{
    /**
     * Queues one fetch after the journal installs code naming a new machine program.
     */
    public function handle(ProgramDownload $download, Dispatcher $jobs): void
    {
        $version = $download->version();

        if (MachineProgram::query()->where('version', $version)->exists()) {
            return;
        }

        if (! $this->hasProgramUsers()) {
            return;
        }

        if (MachineProgram::startFetch($version)) {
            $jobs->dispatch(new FetchProgram());
        }
    }

    /**
     * Whether a Runs processes machine or an open line needs the program.
     */
    private function hasProgramUsers(): bool
    {
        return Machine::query()->whereNotNull('process_key_digest')->exists()
            || MachineOffer::query()->open()->exists();
    }
}
