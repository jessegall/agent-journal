<?php

declare(strict_types=1);

namespace Domain\Machines\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Machines\Commands\NoteQuietWorker\NoteQuietWorkerCommand;
use Domain\Machines\Commands\NoteSilentService\NoteSilentServiceCommand;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Tries;

/**
 * Tells the open pages of what only time can end: a silent connection service and a worker that stopped reporting.
 */
#[RunEvery(1)]
#[Tries(1)]
final readonly class NoticeSilentService implements BusMessage, ShouldQueue
{
    private const int MOST = 500;

    /**
     * Reads the one row of the service and the workers whose lease just ended.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (MachineKeys::kept() as $keys) {
            if (! $keys->isServiceHeard() && $keys->silent_since->isEmpty() && $keys->lastHeard()->isDefined()) {
                $commands->dispatch(new NoteSilentServiceCommand());
            }
        }

        foreach (Machine::query()->justGoneQuiet()->limit(self::MOST)->pluck('id') as $machineId) {
            $commands->dispatch(new NoteQuietWorkerCommand($machineId));
        }
    }
}
