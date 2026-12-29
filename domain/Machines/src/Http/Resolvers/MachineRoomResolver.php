<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Resolvers;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\SignalledResolver;
use Domain\Machines\Contracts\MachineWorkSource;
use Domain\Machines\Data\MachineRoomLineData;
use Domain\Machines\Events\MachineRoomEvent;
use Domain\Machines\Http\Requests\MachineShowRequest;
use Domain\Machines\Models\Machine;
use Domain\Machines\Support\MachineRoomLoader;
use Domain\Machines\Support\MachineRows;
use Illuminate\Database\Eloquent\Collection;
use Override;

/**
 * The room of the machine of the address.
 *
 * @implements PageResolver<MachineRoomLineData>
 */
final readonly class MachineRoomResolver implements PageResolver, SignalledResolver
{
    public function __construct(
        private MachineShowRequest $request,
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
        $place = RecordReference::to(Machine::class, $this->request->machine()->id);
        $signals = [['broadcastName' => DataResolver::broadcastNameAt(MachineRoomEvent::class, $place)]];

        foreach ($this->journal->extensions()->implementing(MachineWorkSource::class)->make() as $source) {
            array_push($signals, ...$source->roomSignals());
        }

        return $signals;
    }

    /**
     * Its agents, free memory and limit.
     */
    #[Override]
    public function resolve(): MachineRoomLineData
    {
        $machine = $this->request->machine();

        $this->rooms->load(new Collection([$machine]));

        return $this->rows->roomOf($machine);
    }
}
