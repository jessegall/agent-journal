<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the run of each connected terminal chat whose driver gave no sign for a while, as a crash or a lost connection
 * leaves no hook to end it.
 */
#[RunEvery(1)]
final class EndQuietTerminalRun implements BusMessage, ShouldQueue
{
    /**
     * Ends the run of every quiet connected chat; the chat goes offline when its run ends.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (TerminalChat::query()->quietConnectedSince(now())->get() as $chat) {
            $commands->dispatch(new EndQuietTerminalRunCommand($chat->id));
        }
    }
}
