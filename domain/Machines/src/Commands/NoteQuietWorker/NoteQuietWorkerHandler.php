<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\NoteQuietWorker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Models\Machine;

/**
 * Raises the change the lease's end made.
 */
#[Handles(NoteQuietWorkerCommand::class)]
final readonly class NoteQuietWorkerHandler extends CommandHandler
{
    /**
     * Tells the open pages of the machine.
     *
     * @param  Machine  $machine
     * @return void
     */
    public function handle(Machine $machine): void
    {
        $machine->noteQuiet();
    }
}
