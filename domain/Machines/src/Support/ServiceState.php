<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Domains\DomainRegistry;
use App\Engine\Options\None;
use Domain\Machines\Data\ServiceDoorsData;
use Domain\Machines\Data\ServiceLineData;
use Domain\Machines\Data\ServiceMachineData;
use Domain\Machines\Data\ServiceStateData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineKeys;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\MachinesDomain;

/**
 * What is true of the machines now, as the connection service is told it.
 */
final readonly class ServiceState
{
    private const int MOST = 500;

    public function __construct(private ConnectDoors $doors, private DomainRegistry $domains) {}

    /**
     * The state at the revision held. A journal with the domain off, or about to be, has every door closed.
     */
    public function read(bool $isClosed = false): ServiceStateData
    {
        $revision = MachineKeys::kept()->map(static fn (MachineKeys $keys): int => $keys->revision)->getOrElse(0);

        if ($isClosed || ! $this->domains->runs(MachinesDomain::class)) {
            return new ServiceStateData($revision, new ServiceDoorsData(new None(), false), [], []);
        }

        $doors = new ServiceDoorsData($this->doors->front(), $this->doors->isNetworkOpen());

        return new ServiceStateData($revision, $doors, $this->machines(), $this->lines());
    }

    /**
     * Each machine that may run processes.
     *
     * @return list<ServiceMachineData>
     */
    private function machines(): array
    {
        return Machine::query()->runningProcesses()->orderBy('id')->limit(self::MOST)->get()
            ->map(static fn (Machine $machine): ServiceMachineData => new ServiceMachineData(
                $machine->id,
                $machine->process_key_digest->get(),
                $machine->events_from,
                $machine->isConnectedToService(),
            ))
            ->values()
            ->all();
    }

    /**
     * Each line that waits for its machine.
     *
     * @return list<ServiceLineData>
     */
    private function lines(): array
    {
        return MachineOffer::query()->open()->orderBy('id')->limit(self::MOST)->get()
            ->map(static fn (MachineOffer $offer): ServiceLineData => new ServiceLineData(
                $offer->id,
                $offer->code_digest->get(),
                $offer->code_expires_at->getTimestamp(),
            ))
            ->values()
            ->all();
    }
}
