<?php

declare(strict_types=1);

namespace Domain\Terminals\Mcp\Tools;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Mcp\IndexTool;
use Domain\Terminals\Mcp\MachineListFilter;
use Domain\Terminals\Models\Machine;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Lists only the machines of the user for whom the actor works.
 *
 * @extends IndexTool<Machine>
 */
#[Name('machines_index')]
#[Description('terminals.mcp.machines.description')]
final class IndexMachinesTool extends IndexTool
{
    protected bool $isNumbered = false;

    public function __construct(private readonly CurrentActor $current, private readonly ActorUserReader $users) {}

    #[Override]
    protected function query(Request $request): Builder
    {
        $actor = $this->current->actor();
        $ownerId = $this->users->userIdOf($actor->actorId());

        return Machine::query()->forActorId($ownerId)->connected()->orderBy('name')->orderBy('id');
    }

    #[Override]
    protected function itemOf(Model $record): array
    {
        $machine = $record->asResource();

        return [
            'name' => $machine->name->get(),
            'status' => $machine->status->value,
            'drivers' => $machine->drivers,
            'room' => $machine->room,
        ];
    }

    #[Override]
    protected function filterType(): string
    {
        return MachineListFilter::class;
    }
}
