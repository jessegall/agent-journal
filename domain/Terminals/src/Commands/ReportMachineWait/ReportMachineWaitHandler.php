<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\ReportMachineWait;

use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;

/**
 * Notifies the main agent that a run remains open while its machine is away.
 */
#[Handles(ReportMachineWaitCommand::class)]
final readonly class ReportMachineWaitHandler extends CommandHandler
{
    public function __construct(private AgentsApi $agents, private MachinesApi $machines) {}

    /**
     * Holds the notice when this run has not already reported this wait.
     */
    public function handle(MachineAgent $machineAgent): void
    {
        $machine = $this->machines->findFirst(MachineFilters::quiet()->only($machineAgent->machine_id));

        foreach ($machine as $quiet) {
            if (! $machineAgent->announceWait()) {
                return;
            }

            foreach (TerminalChat::findById($machineAgent->terminal_chat_id) as $chat) {
                foreach ($chat->parent_actor_id as $parent) {
                    $message = __('terminals.machines.run_waiting', ['machine' => $quiet->name->get()]);
                    $key = 'machine-waiting:'.$machineAgent->id;
                    $notice = new MachineRunNotice($parent, $key, $message);

                    $this->agents->holdNotice($notice);
                }
            }
        }
    }
}
