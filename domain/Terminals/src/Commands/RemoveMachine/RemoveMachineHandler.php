<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RemoveMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Terminals\Models\Machine;
use Generator;

/**
 * Ends one connection or withdraws its unused line.
 */
#[Handles(RemoveMachineCommand::class)]
final readonly class RemoveMachineHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * Revokes the machine's run tokens along with its own key.
     *
     * @param  Machine  $machine
     * @return Generator<int, EndDriverRunCommand, mixed, void>
     */
    public function handle(Machine $machine): Generator
    {
        foreach ($machine->runIds() as $runId) {
            $run = $this->runs->findById($runId);

            if ($run->isDefined()) {
                yield new EndDriverRunCommand($runId);
            }
        }

        $machine->remove();
    }
}
