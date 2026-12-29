<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\RemoveMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Machines\Contracts\MachineWorkSource;
use Domain\Machines\Models\Machine;
use Generator;

/**
 * Ends one connection or withdraws its unused line.
 */
#[Handles(RemoveMachineCommand::class)]
final readonly class RemoveMachineHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs, private Journal $journal) {}

    /**
     * Revokes the machine's run tokens along with its own key.
     *
     * @param  Machine  $machine
     * @return Generator<int, EndDriverRunCommand, mixed, void>
     */
    public function handle(Machine $machine): Generator
    {
        foreach ($this->journal->extensions()->implementing(MachineWorkSource::class)->make() as $source) {
            foreach ($source->runIds($machine->id) as $runId) {
                $run = $this->runs->findById($runId);

                if ($run->isDefined()) {
                    yield new EndDriverRunCommand($runId);
                }
            }
        }

        $machine->remove();
    }
}
