<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Machines\Data\MachineRowData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRoomLoader;
use Override;

/**
 * Reads the viewer's connected machines and the entries a journal owner may remove.
 *
 * @implements PageResolver<list<MachineRowData>>
 */
final readonly class MachinesResolver implements PageResolver
{
    public function __construct(
        private CurrentActor $current,
        private JournalOwners $owners,
        private MachineRoomLoader $rooms,
    ) {}

    /**
     * The rows this actor can see, with the actions available on each.
     */
    #[Override]
    public function resolve(): array
    {
        $actor = $this->current->actor();
        $machines = Machine::query()->connected()->orderBy('name')->orderBy('id');

        if (! $this->owners->includes($actor)) {
            $machines->forActor($actor);
        }

        $found = $machines->limit(100)->get();

        $this->rooms->load($found);

        return $found
            ->map(static fn (Machine $machine): MachineRowData => self::rowOf($machine, $actor->actorId()))
            ->values()
            ->all();
    }

    /**
     * Reads a row without passing either of its digests to the page.
     */
    private static function rowOf(Machine $machine, string $actorId): MachineRowData
    {
        $resource = $machine->asResource();

        return MachineRowData::of($resource, $machine->actor_id === $actorId);
    }
}
