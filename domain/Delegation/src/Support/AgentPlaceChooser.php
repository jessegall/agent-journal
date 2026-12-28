<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use Domain\Core\Agents\Contracts\AgentPlace;
use Domain\Core\Agents\Contracts\AgentStartDriver;
use Domain\Core\Agents\Contracts\HostStartDriver;
use Domain\Core\Agents\Dto\BesideRun;
use Domain\Core\Agents\Dto\OnMachine;
use Domain\Core\Agents\Dto\OnServer;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Exceptions\DelegationRefused;
use Domain\Projects\Enums\WorkspaceMode;

/**
 * Chooses where a dispatched agent runs.
 */
final readonly class AgentPlaceChooser
{
    public function __construct(private Journal $journal) {}

    /**
     * The machine that was named; refused while no part of the journal has machines.
     */
    public function onMachine(string $name, DispatchAgentData $data, RunOrigin $origin): OnMachine
    {
        $place = new OnMachine($name, new Some($origin), $data->projectChoice(), $data->commitChoice());
        $drivers = $this->journal->extensions()->implementing(AgentStartDriver::class)->make();
        $isTaken = array_any($drivers, static fn (AgentStartDriver $driver): bool => $driver->accepts($place));

        return Option::when($isTaken, $place)->getOrThrow(DelegationRefused::machinesUnavailable());
    }

    /**
     * Beside the run when a terminal there offers that, or else the journal's containers. One with an image only runs in a
     * container; refused beside a terminal that is away.
     *
     * @param  DispatchAgentData  $data
     * @param  RunOrigin  $place
     * @param  WorkspaceMode  $mode
     * @param  Option<DriverRunContract>  $host  the active run at that place
     * @return AgentPlace
     */
    public function near(
        DispatchAgentData $data,
        RunOrigin $place,
        WorkspaceMode $mode,
        Option $host = new None(),
    ): AgentPlace {
        if ($data->imageChoice()->isDefined()) {
            return new OnServer();
        }

        $hosts = $this->journal->extensions()->implementing(HostStartDriver::class)->make();

        if (array_any($hosts, static fn (HostStartDriver $driver): bool => $driver->offersHost($place))) {
            return new BesideRun($place, $mode->is(WorkspaceMode::Worktree));
        }

        $isAtTerminal = $host
            ->filter(static fn (DriverRunContract $run): bool => $run->type->is(DriverRunType::Terminal))
            ->isDefined();

        if ($isAtTerminal) {
            throw DelegationRefused::terminalAway();
        }

        return new OnServer();
    }
}
