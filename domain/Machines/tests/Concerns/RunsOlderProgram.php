<?php

declare(strict_types=1);

namespace Domain\Machines\Tests\Concerns;

use App\Engine\Options\Some;
use Domain\Machines\Commands\KeepProgram\KeepProgramCommand;
use Domain\Machines\Commands\RecordMachineConnection\RecordMachineConnectionCommand;
use Domain\Machines\Data\MachineConnectionData;
use Domain\Machines\Models\Machine;
use Domain\Machines\Models\MachineProgram;
use Domain\Machines\Support\ProgramDownload;

/**
 * A machine that is connected with an older program than the journal ships, and the release the journal keeps.
 */
trait RunsOlderProgram
{
    use ReachesConnectionService;

    /**
     * A connected machine whose program says this version.
     */
    protected function connectedMachine(string $version = '0.9.0'): Machine
    {
        $machineId = $this->processMachine()->id;
        $data = MachineConnectionData::validateAndCreate([
            'door' => 'front', 'caller' => 'unknown', 'version' => $version, 'protocol' => 1, 'system' => 'linux-arm',
            'docker' => 'on', 'places' => 2, 'memoryBytes' => 1, 'diskBytes' => 1, 'hasYes' => true,
        ]);

        $this->dispatch(new RecordMachineConnectionCommand(new Some($machineId), $data));

        return Machine::query()->findOrFail($machineId);
    }

    /**
     * Keeps the release of this journal's version, as the fetching does.
     */
    protected function keepRelease(): string
    {
        $version = app(ProgramDownload::class)->version();

        MachineProgram::startFetch($version);
        $digests = ['linux-arm' => hash('sha256', 'linux arm')];

        $this->dispatch(new KeepProgramCommand($version, hash('sha256', 'manifest'), $digests));

        return $version;
    }
}
