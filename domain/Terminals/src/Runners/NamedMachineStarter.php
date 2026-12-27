<?php

declare(strict_types=1);

namespace Domain\Terminals\Runners;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Contracts\MachineAgentStarter;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Agents\Dto\MachineAgentStart;
use Domain\Terminals\Commands\StartMachineAgent\StartMachineAgentCommand;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Resources\MachineResource;
use Domain\Terminals\Support\MachineAccess;
use Override;

/**
 * Resolves the name in the requesting user's machines before starting the agent.
 */
final readonly class NamedMachineStarter implements MachineAgentStarter
{
    public function __construct(private CommandBus $commands, private MachineAccess $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startOnMachine(Actor $actor, MachineAgentStart $start): StartedConversationData
    {
        $ownerId = $this->access->ownerFor($actor, $start->origin);

        if (strtolower($start->name) === 'any') {
            return $this->startWhereThereIsRoom($start, $ownerId);
        }

        $machine = Machine::query()->connected()->forActorId($ownerId)->where('name', $start->name)->option()
            ->getOrThrow(MachineRefused::unknown());

        return $this->commands->dispatch(new StartMachineAgentCommand($machine->id, $start));
    }

    /**
     * Reserves the highest ranked machine that still has room once its record is locked.
     */
    private function startWhereThereIsRoom(MachineAgentStart $start, string $ownerId): StartedConversationData
    {
        $machines = Machine::query()->connected()->forActorId($ownerId)->orderBy('name')->get()
            ->map(static fn (Machine $machine): MachineResource => $machine->asResource());

        $driver = $start->options->provider->key();

        $available = $machines->filter(self::canTake($driver, ?))
            ->sort(static fn (MachineResource $a, MachineResource $b): int => $a->room->compare($b->room));

        foreach ($available as $machine) {
            try {
                $conversation = $this->commands->dispatch(new StartMachineAgentCommand($machine->id, $start));

                $placement = self::choiceOf($machine);

                return $conversation->withPlacement($placement);
            } catch (MachineRefused $refusal) {
                if (! $refusal->mayTryAnotherMachine()) {
                    throw $refusal;
                }
            }
        }

        $rooms = $machines->map(self::roomOf(...))->implode("\n");

        throw MachineRefused::noRoom($rooms);
    }

    /**
     * Whether this machine appears to have room for the requested driver.
     */
    private static function canTake(string $driver, MachineResource $machine): bool
    {
        return $machine->status->is(MachineStatus::Online)
            && in_array($driver, $machine->drivers, true)
            && $machine->room->hasRoom();
    }

    /**
     * The connection state and number of occupied places.
     */
    private static function roomOf(MachineResource $machine): string
    {
        return __('terminals.machines.room', [
            'machine' => $machine->name->get(),
            'agents' => $machine->room->agents,
            'limit' => $machine->room->agentsAtOnce,
            'status' => $machine->status->label(),
        ]);
    }

    /**
     * The selected machine and the facts used to rank it.
     */
    private static function choiceOf(MachineResource $machine): string
    {
        return __('terminals.machines.chosen', [
            'machine' => $machine->name->get(),
            'places' => $machine->room->freePlaces(),
            'megabytes' => $machine->room->freeMemoryMegabytes,
            'waiting' => $machine->room->waitingProcesses,
        ]);
    }
}
