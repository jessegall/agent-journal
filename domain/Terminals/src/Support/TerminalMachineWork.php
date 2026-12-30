<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Machines\Contracts\MachineWorkSource;
use Domain\Terminals\Events\MachineRunEvent;
use Domain\Terminals\Models\MachineAgent;
use Override;

/**
 * The runs of agents and terminal chats that are on a machine.
 */
final readonly class TerminalMachineWork implements MachineWorkSource
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function placesTaken(array $machineIds): array
    {
        $reserved = MachineAgent::query()->onMachines($machineIds)->usingRoom()->get(['machine_id', 'run_id']);
        $reservedRuns = $reserved->mapWithKeys(static fn (MachineAgent $agent): array => [$agent->run_id => true]);

        $taken = array_count_values(
            $reserved->map(static fn (MachineAgent $agent): string => $agent->machine_id)->all(),
        );

        foreach ($this->runs->findMany(DriverRunFilters::atExecutionHosts($machineIds)->open()) as $run) {
            if ($reservedRuns->has($run->id)) {
                continue;
            }

            $host = $run->executionHost->get();

            $taken[$host] = ($taken[$host] ?? 0) + 1;
        }

        return $taken;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runIds(string $machineId): iterable
    {
        return MachineAgent::query()->onMachine($machineId)->lazyById()
            ->map(static fn (MachineAgent $agent): string => $agent->run_id);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function roomSignals(): array
    {
        return [MachineRunEvent::class];
    }
}
