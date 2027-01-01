<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Terminals\Commands\EndQuietTerminalRun\EndQuietTerminalRunCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Ends the run of a lost program that something waits for, once its machine has been back long enough for every sign.
 */
final class EndLostProgramRun implements BusMessage, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $terminalChatId) {}

    /**
     * Ends the run when its program is still lost.
     */
    public function handle(CommandBus $commands): void
    {
        foreach (TerminalChat::findById($this->terminalChatId) as $chat) {
            $commands->dispatch(new EndQuietTerminalRunCommand($chat->id));
        }
    }
}
