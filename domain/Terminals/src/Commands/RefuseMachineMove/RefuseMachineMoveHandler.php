<?php

declare(strict_types=1);

namespace Domain\Terminals\Commands\RefuseMachineMove;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Machines\Contracts\MachineContract;
use Domain\Machines\Contracts\MachinesApi;
use Domain\Machines\MachineFilters;
use Domain\Notifications\Contracts\NotificationsApi;
use Domain\Terminals\Data\MachineMoveData;
use Domain\Terminals\Dto\MachineRunNotice;
use Domain\Terminals\Events\TerminalNewsReported;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Keeps a refused move for a while, and notifies the agent and its owner when it is given up.
 */
#[Handles(RefuseMachineMoveCommand::class)]
final readonly class RefuseMachineMoveHandler extends CommandHandler
{
    public function __construct(
        private Dispatcher $events,
        private NotificationsApi $notifications,
        private MachinesApi $machines,
    ) {}

    /**
     * Ends a move whose destination was removed at once, and any other after it stayed refused too long.
     */
    public function handle(MachineAgent $machineAgent): void
    {
        foreach ($machineAgent->move as $move) {
            $filters = MachineFilters::all()->only($move->destinationId);

            if ($this->machines->exists($filters) && ! $move->isRefusedTooLong()) {
                $machineAgent->postponeMove();

                return;
            }

            $message = $this->machines->findById($move->destinationId)->map(self::unavailableMessage(...))
                ->getOrElse(__('terminals.machines.move_ended_removed'));

            $machineAgent->endMove();

            $this->announce($machineAgent, $move, $message);
        }
    }

    /**
     * Why a move to a machine that is still connected ended.
     */
    private static function unavailableMessage(MachineContract $destination): string
    {
        return __('terminals.machines.move_ended', ['machine' => $destination->name->get()]);
    }

    /**
     * Notifies the agent and the owner of its chat why the move ended.
     */
    private function announce(MachineAgent $run, MachineMoveData $move, string $message): void
    {
        foreach (TerminalChat::findById($run->terminal_chat_id) as $chat) {
            $key = 'machine-move-ended:'.$run->id.':'.$move->requestedAt;
            $notice = new MachineRunNotice($chat->agent_actor_id, $key, $message);
            $title = __('terminals.machines.move_ended_title');

            $this->events->dispatch(TerminalNewsReported::ofNotice($notice));

            $this->notifications->create($title, $message, $chat->owner_id);
        }
    }
}
