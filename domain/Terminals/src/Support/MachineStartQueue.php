<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Enums\MachineStatus;
use Domain\Terminals\Data\MachineReadingData;
use Domain\Terminals\Data\TerminalAgentStartData;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;

/**
 * The runs that wait for their start on a machine.
 */
final readonly class MachineStartQueue
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Accepts the worker's receipts and gives the oldest run whose files are ready; none while the machine cannot take
     * one.
     *
     * @param  MachineContract  $machine
     * @param  MachineReadingData  $reading
     * @return Option<TerminalAgentStartData>
     */
    public function next(MachineContract $machine, MachineReadingData $reading): Option
    {
        if ($machine->status->isNot(MachineStatus::Online)) {
            return new None();
        }

        $this->acknowledge($machine->id, $reading);

        $taken = MachineAgent::query()->onMachine($machine->id)->where('state', MachineAgentState::Ready)
            ->oldest('id')->option()
            ->filter(static fn (): bool => $machine->room()->hasMemory());

        foreach ($taken as $run) {
            $this->beginStart($run);
        }

        return $taken->map(static fn (MachineAgent $run): TerminalAgentStartData => $run->startData());
    }

    /**
     * Shows that the machine took the run, from when its start itself runs; asked again, it changes nothing.
     */
    private function beginStart(MachineAgent $run): void
    {
        foreach (TerminalChat::findById($run->terminal_chat_id) as $chat) {
            $this->agents->recordStartStep($chat->agent_actor_id, $chat->inbox_id, StartStep::StartDriver);
        }
    }

    /**
     * Marks only starts delivered to this machine as running.
     */
    private function acknowledge(string $machineId, MachineReadingData $reading): void
    {
        $ids = $reading->startedRunIds();

        if ($ids === []) {
            return;
        }

        $ready = MachineAgent::query()->onMachine($machineId)->where('state', MachineAgentState::Ready);

        foreach ($ready->whereIn('run_id', $ids)->get() as $run) {
            $run->confirmStart();
        }
    }
}
