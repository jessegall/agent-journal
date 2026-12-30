<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Extensions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\Enums\MachineStatus;
use Domain\Terminals\Commands\StopMachineAgent\StopMachineAgentCommand;
use Domain\Terminals\Data\MachinePreparationData;
use Domain\Terminals\Dto\MachineChatStatus;
use Domain\Terminals\Enums\MachineAgentState;
use Domain\Terminals\Enums\MachinePreparationResult;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Policies\MachineAgentPolicy;

/**
 * The machine and state of the chat's run, when it was dispatched to a connected machine.
 */
final readonly class MachineChatNotice
{
    public function __construct(
        private CurrentActor $current,
        private MachineAgentPolicy $policy,
        private MachinesApi $machines,
    ) {}

    /**
     * The run's latest state or the machine's last observed availability.
     *
     * @param  TerminalChat  $chat
     * @return Option<MachineChatStatus>
     */
    public function forChat(TerminalChat $chat): Option
    {
        return MachineAgent::query()->where('terminal_chat_id', $chat->id)->latest('id')->option()
            ->flatMap(
                fn (MachineAgent $run): Option => $this->machines
                    ->findById($run->machine_id)
                    ->map($this->notice($run, ?)),
            );
    }

    /**
     * The name of the machine beside its run's status.
     */
    private function notice(MachineAgent $run, MachineContract $machine): MachineChatStatus
    {
        $status = $machine->status;

        $showConnection = $run->ended_at->isEmpty() && $run->state->isNot(MachineAgentState::Stopping);

        $label = $status->isNot(MachineStatus::Online) && $showConnection
            ? $status->label()
            : $run->state->label();

        $text = __('terminals.machines.chat_status', [
            'machine' => $machine->name->get(),
            'status' => $label,
        ]);

        $detail = $run->preparation->map(self::preparationOf(...));
        $stop = $this->stopAction($run);

        return new MachineChatStatus($text, $detail, $stop);
    }

    /**
     * A Stop action only when the viewer owns this live run's machine.
     *
     * @param  MachineAgent  $run
     * @return Option<PageActionData>
     */
    private function stopAction(MachineAgent $run): Option
    {
        $isOver = $run->ended_at->isDefined() || $run->state->is(MachineAgentState::Stopping);

        if ($isOver || ! $this->policy->update($this->current->actor(), $run)) {
            return new None();
        }

        $label = __('terminals.machines.window.stop');
        $confirm = __('terminals.machines.window.stop_agent');
        $action = PageActionData::ofCommand($label, StopMachineAgentCommand::class, $run->id);

        return Option::fromValue($action->withConfirm($confirm));
    }

    /**
     * The result and last lines of the copy's preparation command.
     */
    private static function preparationOf(MachinePreparationData $preparation): string
    {
        $label = $preparation->result->is(MachinePreparationResult::Failed)
            ? __('terminals.machines.prepare_failed')
            : __('terminals.machines.prepare_done');

        return implode("\n", [$label, ...$preparation->output]);
    }
}
