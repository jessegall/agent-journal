<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\SendProgram;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Jobs\SendProgram;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\ProgramDownload;
use Generator;

/**
 * Starts the sending once the journal keeps a sealed program that is newer than that of the machine.
 */
#[Handles(SendProgramCommand::class)]
final readonly class SendProgramHandler extends CommandHandler
{
    public function __construct(private ProgramDownload $download) {}

    /**
     * Sends nothing to a machine that is away, has no right Runs processes or is up to date.
     *
     * @param  SendProgramCommand  $command
     * @param  Machine  $machine
     * @return Generator<int, SendProgram, mixed, null>
     */
    public function handle(SendProgramCommand $command, Machine $machine): Generator
    {
        if ($this->download->isDueFor($machine)) {
            yield new SendProgram($machine->id);
        }

        return null;
    }
}
