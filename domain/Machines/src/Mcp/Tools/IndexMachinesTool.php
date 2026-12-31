<?php

declare(strict_types=1);

namespace Domain\Machines\Mcp\Tools;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Machines\Mcp\MachineListFilter;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Support\MachineListAccess;
use Domain\Machines\Support\MachineRoomLoader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists only the machines of the user for whom the actor works, each with its id and the rights it has.
 *
 * @extends IndexTool<Machine>
 */
#[Name('machines_index')]
#[Description('machines.mcp.machines.description')]
final class IndexMachinesTool extends IndexTool
{
    protected bool $isNumbered = false;

    /**
     * Whether the connection service was in contact lately, read once for the list.
     */
    private bool $isServiceHeard = false;

    public function __construct(
        private readonly CurrentActor $current,
        private readonly ActorUserReader $users,
        private readonly MachineListAccess $access,
        private readonly MachineRoomLoader $rooms,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function query(Request $request): Builder
    {
        $actor = $this->current->actor();
        $ownerId = $this->users->userIdOf($actor->actorId());

        $this->access->require($actor, $ownerId);

        $heard = MachineKeys::kept()->filter(static fn (MachineKeys $keys): bool => $keys->isServiceHeard());

        $this->isServiceHeard = $heard->isDefined();

        return Machine::query()->forActorId($ownerId)->known()->orderBy('name')->orderBy('id')
            ->afterQuery($this->rooms->load(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function itemOf(Model $record): array
    {
        $machine = $record->asResource();

        return [
            'id' => $record->id,
            'name' => $machine->name->get(),
            'status' => $machine->status->value,
            'drivers' => $machine->drivers,
            'room' => $machine->room(),
            ...$this->processesOf($record),
        ];
    }

    /**
     * Whether it may run processes and is connected for that; nothing for a machine without that right.
     *
     * @param  Machine  $machine
     * @return array{runsProcesses?: array{isOnline: bool}}
     */
    private function processesOf(Machine $machine): array
    {
        if ($machine->process_key_digest->isEmpty()) {
            return [];
        }

        return ['runsProcesses' => ['isOnline' => $this->isOnline($machine)]];
    }

    /**
     * Whether the machine is connected to the connection service, as far as the service was in contact.
     */
    private function isOnline(Machine $machine): bool
    {
        return $this->isServiceHeard && $machine->isConnectedToService();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function filterType(): string
    {
        return MachineListFilter::class;
    }
}
