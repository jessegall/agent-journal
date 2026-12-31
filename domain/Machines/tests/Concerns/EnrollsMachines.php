<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Machines\Commands\ApproveMachine\ApproveMachineCommand;
use Domain\Machines\Commands\EnrollMachine\EnrollMachineCommand;
use Domain\Machines\Data\ApproveMachineData;
use Domain\Machines\Data\EnrollMachineData;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Resources\MachineResource;

/**
 * Takes a line through the request of its machine and the yes of its owner.
 */
trait EnrollsMachines
{
    use OffersProcessLines;

    /**
     * The request of the machine with this key, as the connection service passes it on.
     *
     * @param  array<string, mixed>  $values
     */
    protected function enrollData(string $key, array $values = []): EnrollMachineData
    {
        return EnrollMachineData::of([
            'key' => hash('sha256', $key),
            'name' => 'Tower',
            'places' => 3,
            'memoryBytes' => 4 * 1024 ** 3,
            'diskBytes' => 20 * 1024 ** 3,
            'door' => 'front',
            'caller' => 'unknown',
            ...$values,
        ]);
    }

    protected function enroll(MachineOffer $offer, string $key, string $name = 'Tower', int $protocol = 1): EnrollOutcome
    {
        $data = $this->enrollData($key, ['name' => $name, 'protocol' => $protocol]);

        return $this->dispatch(new EnrollMachineCommand(new Some($offer->id), $data));
    }

    protected function approve(MachineOffer $offer, string $key): MachineResource
    {
        $data = new ApproveMachineData(hash('sha256', $key));

        return $this->dispatch(new ApproveMachineCommand($offer->id, $data));
    }

    /**
     * A machine that may run processes, as the current user allowed it.
     *
     * @param  Option<string>  $machineId  the machine that gets the right; none for a new one
     */
    protected function processMachine(
        string $key = 'tower',
        string $name = 'Tower',
        Option $machineId = new None(),
    ): MachineResource {
        [, $offer] = $this->offerProcessLine($machineId);

        $this->enroll($offer, $key, $name);

        return $this->approve($offer->refresh(), $key);
    }
}
