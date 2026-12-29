<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\StopMachineRight;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Enums\MachineRight;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Support\MachineRunEndings;
use Generator;

/**
 * Ends the key of the right; stopping Hosts agents also ends the runs of the agents on the machine.
 */
#[Handles(StopMachineRightCommand::class)]
final readonly class StopMachineRightHandler extends CommandHandler
{
    public function __construct(private MachineRunEndings $runs) {}

    /**
     * Stops the right of a machine of the actor.
     *
     * @param  StopMachineRightCommand  $command
     * @param  Actor  $actor
     * @param  Machine  $machine
     * @return Generator<int, EndDriverRunCommand|TellConnections, mixed, void>
     */
    public function handle(StopMachineRightCommand $command, Actor $actor, Machine $machine): Generator
    {
        if ($command->right->is(MachineRight::HostsAgents)) {
            yield from $this->runs->of($machine->id);
        }

        $machine->stop($actor, $command->right);

        if ($command->right->is(MachineRight::RunsProcesses)) {
            MachineLogLine::createOrRepeat(
                new MachineLogEntry($machine->actor_id, MachineLogType::Removed, new Some($machine->id)),
            );

            yield new TellConnections();
        }
    }
}
