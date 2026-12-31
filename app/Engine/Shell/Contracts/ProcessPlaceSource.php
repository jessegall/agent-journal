<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Shell\Dto\PlaceRequest;
use App\Engine\Shell\Dto\PlaceRoom;
use App\Engine\Shell\Dto\ProcessPlace;
use App\Engine\Shell\Exceptions\ProcessRefused;

/**
 * Gives a process another place to run than beside its agent.
 */
interface ProcessPlaceSource
{
    /**
     * The word a process keeps for a place of this source, such as machine.
     */
    public function key(): string;

    /**
     * What starts, reads and stops the processes of this source.
     */
    public function launcher(): ProcessLauncher;

    /**
     * Whether the machine of the process cannot be heard now, so its silence says nothing.
     */
    public function isAway(string $processId): bool;

    /**
     * The line the process waits in and the machine that was named for it.
     *
     * @throws ProcessRefused when the named machine cannot take it
     */
    public function placeFor(PlaceRequest $request): ProcessPlace;

    /**
     * The room of each of the machines that can take a process now; one that cannot is left out.
     *
     * @param  list<string>  $machineIds
     * @return list<PlaceRoom>
     */
    public function rooms(array $machineIds): array;
}
