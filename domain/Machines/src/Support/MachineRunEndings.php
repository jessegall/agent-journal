<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Domain\Machines\Contracts\MachineWorkSource;
use Generator;

/**
 * Ends the driver runs whose credentials belong to a machine.
 */
final readonly class MachineRunEndings
{
    public function __construct(private DriverRunStore $runs, private Journal $journal) {}

    /**
     * One command for each run of the machine that is still there.
     *
     * @param  string  $machineId
     * @return Generator<int, EndDriverRunCommand, mixed, void>
     */
    public function of(string $machineId): Generator
    {
        foreach ($this->journal->extensions()->implementing(MachineWorkSource::class)->make() as $source) {
            foreach ($source->runIds($machineId) as $runId) {
                if ($this->runs->findById($runId)->isDefined()) {
                    yield new EndDriverRunCommand($runId);
                }
            }
        }
    }
}
