<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ApproveMachine;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Machines\Dto\MachineLogEntry;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Jobs\TellConnections;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineLogLine;
use Domain\Machines\Models\MachineOffer;
use Generator;

/**
 * Gives the machine of the line its right, a new one or the one the line was made for, and ends the line.
 */
#[Handles(ApproveMachineCommand::class)]
final readonly class ApproveMachineHandler extends CommandHandler
{
    public function __construct(private ActorResolver $actors) {}

    /**
     * The machine that may now run processes; a yes that was given before gives it again.
     *
     * @param  ApproveMachineCommand  $command
     * @param  MachineOffer  $offer
     * @return Generator<int, TellConnections, mixed, Machine>
     */
    public function handle(ApproveMachineCommand $command, MachineOffer $offer): Generator
    {
        foreach ($offer->approvedWith($command->data->key) as $machineId) {
            return Machine::query()->findOrFail($machineId);
        }

        $machine = $offer->machine_id
            ->map(static fn (string $id): Machine => Machine::query()->findOrFail($id))
            ->getOrCall(fn (): Machine => $this->newMachine($command, $offer));

        $machine->allowProcesses($offer, $command->data);

        $offer->settle($machine);

        MachineLogLine::createOrRepeat(new MachineLogEntry(
            $machine->actor_id,
            MachineLogType::Allowed,
            new Some($machine->id),
            new Some($offer->door->get()),
            new Some($offer->caller->get()),
        ));

        yield new TellConnections(yesFor: new Some($machine->id));

        return $machine;
    }

    /**
     * A new machine for the line, owned by who the line is of.
     */
    private function newMachine(ApproveMachineCommand $command, MachineOffer $offer): Machine
    {
        $owner = $this->actors->actorOf($offer->actor_id);

        return Machine::createFor($owner, $offer, $command->data);
    }
}
