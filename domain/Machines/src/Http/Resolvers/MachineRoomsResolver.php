<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use Domain\Machines\Contracts\MachineWorkSource;
use Domain\Machines\Data\MachineRoomLineData;
use Domain\Machines\Events\MachineRoomEvent;
use Domain\Machines\Support\MachineRoomLoader;
use Domain\Machines\Support\MachineRows;
use Domain\Machines\Support\VisibleMachines;
use Override;

/**
 * The room of each listed machine.
 *
 * @implements PageResolver<list<MachineRoomLineData>>
 */
final readonly class MachineRoomsResolver implements PageResolver, SignalledResolver
{
    public function __construct(
        private VisibleMachines $machines,
        private MachineRows $rows,
        private MachineRoomLoader $rooms,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function reloadSignals(): array
    {
        $signals = [MachineRoomEvent::class];

        foreach ($this->journal->extensions()->implementing(MachineWorkSource::class)->make() as $source) {
            array_push($signals, ...$source->roomSignals());
        }

        return $signals;
    }

    /**
     * Read once for all of them.
     */
    #[Override]
    public function resolve(): array
    {
        $machines = $this->machines->read();

        $this->rooms->load($machines);

        return $machines->map($this->rows->roomOf(...))->values()->all();
    }
}
