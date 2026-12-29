<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Terminals\Commands\AdvanceMachineMove\AdvanceMachineMoveCommand;
use Domain\Terminals\Commands\RefuseMachineMove\RefuseMachineMoveCommand;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\MachineAgent;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;

/**
 * Resumes pending moves after a snapshot or stop has arrived.
 */
#[RunEvery(1)]
final class ResumeMachineMoves implements BusMessage, ShouldQueue
{
    /**
     * Advances a bounded group of moves under their owners' authority.
     */
    public function handle(CommandBus $commands, CurrentActor $current): void
    {
        $runs = MachineAgent::query()->whereNotNull('move')->oldest('updated_at')->limit(20)->get();

        foreach ($runs as $run) {
            foreach ($run->move as $move) {
                foreach (TerminalChat::findById($run->terminal_chat_id) as $chat) {
                    $command = new AdvanceMachineMoveCommand($run->id, $move->destinationId, $chat->id);

                    try {
                        $current->actingAs($chat->owner_id, static fn (): mixed => $commands->dispatch($command));
                    } catch (MachineStartRefused|ModelNotFoundException) {
                        $refusal = new RefuseMachineMoveCommand($run->id);

                        $current->actingAsJournal(static fn (): mixed => $commands->dispatch($refusal));
                    }
                }
            }
        }
    }
}
