<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Terminals\Enums\MachineStatus;
use Domain\Terminals\Exceptions\MachineRefused;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Resources\MachineResource;
use Illuminate\Support\Collection;

/**
 * Chooses among the machines of a user where an agent runs.
 */
final readonly class MachineChooser
{
    /**
     * The machine of the user by this name; refused when it is not there or cannot take the agent now.
     */
    public function named(string $ownerId, string $name): MachineResource
    {
        $machine = Machine::query()
            ->connected()
            ->forActorId($ownerId)
            ->where('name', $name)
            ->option()
            ->getOrThrow(MachineRefused::unknown());

        $machine->checkStart($ownerId);

        return $machine->asResource();
    }

    /**
     * The machine of the user with this id; refused as one by name is.
     */
    public function withId(string $ownerId, string $id): MachineResource
    {
        $machine = Machine::query()
            ->connected()
            ->forActorId($ownerId)
            ->whereKey($id)
            ->option()
            ->getOrThrow(MachineRefused::unknown());

        $machine->checkStart($ownerId);

        return $machine->asResource();
    }

    /**
     * The machine of the user with the most room; the next one takes its place when that one can no longer take the agent.
     */
    public function withMostRoom(string $ownerId, AccountProvider $provider): MachineResource
    {
        $machines = Machine::query()->connected()->forActorId($ownerId)->orderBy('name')->orderBy('id')->get()
            ->map(static fn (Machine $machine): MachineResource => $machine->asResource());

        $ranked = $machines->filter(self::canTake($provider, ?))
            ->sort(static fn (MachineResource $a, MachineResource $b): int => $a->room->compare($b->room));

        foreach ($ranked as $machine) {
            try {
                return $this->withId($ownerId, $machine->id);
            } catch (MachineRefused $refusal) {
                if (! $refusal->mayTryAnotherMachine()) {
                    throw $refusal;
                }
            }
        }

        throw MachineRefused::noRoom(self::roomsOf($machines));
    }

    /**
     * Whether this machine appears to have room for the program of the provider.
     */
    private static function canTake(AccountProvider $provider, MachineResource $machine): bool
    {
        return $machine->status->is(MachineStatus::Online)
            && in_array($provider->key(), $machine->drivers, true)
            && $machine->room->hasRoom();
    }

    /**
     * The connection state and number of occupied places of each machine, a line each.
     *
     * @param  Collection<int, MachineResource>  $machines
     * @return string
     */
    private static function roomsOf(Collection $machines): string
    {
        return $machines->map(static fn (MachineResource $machine): string => __('terminals.machines.room', [
            'machine' => $machine->name->get(),
            'agents' => $machine->room->agents,
            'limit' => $machine->room->agentsAtOnce,
            'status' => $machine->status->label(),
        ]))->implode("\n");
    }
}
