<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\Enums\MachineStatus;
use Domain\Machines\MachineFilters;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Illuminate\Support\Collection;

/**
 * Chooses among the machines of a user where an agent runs.
 */
final readonly class MachineChooser
{
    public function __construct(private MachinesApi $machines, private MachineStartCheck $check) {}

    /**
     * The machine of the user by this name; refused when it is not there or cannot take the agent now.
     */
    public function named(string $ownerId, string $name): MachineContract
    {
        $filters = MachineFilters::forUser($ownerId)->connected()->named($name)->withRoom();

        return $this->able($filters, $ownerId);
    }

    /**
     * The machine of the user with this id; refused as one by name is.
     */
    public function withId(string $ownerId, string $id): MachineContract
    {
        $filters = MachineFilters::forUser($ownerId)->connected()->only($id)->withRoom();

        return $this->able($filters, $ownerId);
    }

    /**
     * The machine of the user with the most room; the next one takes its place when that one can no longer take the agent.
     */
    public function withMostRoom(string $ownerId, AccountProvider $provider): MachineContract
    {
        $machines = $this->machines->findMany(MachineFilters::forUser($ownerId)->connected()->withRoom());

        $ranked = $machines->filter(self::canTake($provider, ?))
            ->sort(static fn (MachineContract $a, MachineContract $b): int => $a->room()->compare($b->room()));

        foreach ($ranked as $machine) {
            try {
                return $this->withId($ownerId, $machine->id);
            } catch (MachineStartRefused $refusal) {
                if (! $refusal->mayTryAnotherMachine()) {
                    throw $refusal;
                }
            }
        }

        throw MachineStartRefused::noRoom(self::roomsOf($machines));
    }

    /**
     * The first machine that fits the filters; refused when there is none or it cannot take the agent now.
     */
    private function able(MachineFilters $filters, string $ownerId): MachineContract
    {
        $found = $this->machines->findFirst($filters);
        $machine = $found->getOrThrow(MachineStartRefused::unknown());

        $this->check->assertMayStart($machine, $ownerId);

        return $machine;
    }

    /**
     * Whether this machine appears to have room for the program of the provider.
     */
    private static function canTake(AccountProvider $provider, MachineContract $machine): bool
    {
        return $machine->status->is(MachineStatus::Online)
            && in_array($provider->key(), $machine->drivers, true)
            && $machine->room()->hasRoom();
    }

    /**
     * The connection state and number of occupied places of each machine, a line each.
     *
     * @param  Collection<string, covariant MachineContract>  $machines
     * @return string
     */
    private static function roomsOf(Collection $machines): string
    {
        return $machines->map(static fn (MachineContract $machine): string => __('terminals.machines.room', [
            'machine' => $machine->name->get(),
            'agents' => $machine->room()->agents,
            'limit' => $machine->room()->agentsAtOnce,
            'status' => $machine->status->label(),
        ]))->implode("\n");
    }
}
