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
 * Ends the run of each connected terminal chat whose driver gave no sign for so long that its terminal is gone, as a
 * crash leaves no hook to end it. A chat that is quiet for less, as during a sleep or without a network, goes on when
 * it is back.
 */
#[RunEvery(1)]
final class EndQuietTerminalRun implements BusMessage, ShouldQueue
{
    /**
     * The most chats ended in one round; the rest follows the next minute.
     */
    private const int ROUND_LIMIT = 100;

    /**
     * Ends the run of each connected terminal that is gone, in one round; the chat goes offline when its run ends.
     */
    public function handle(CommandBus $commands): void
    {
        $chatIds = TerminalChat::query()
            ->goneAt(now())
            ->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->pluck('id');

        foreach ($chatIds as $chatId) {
            $commands->dispatch(new EndQuietTerminalRunCommand($chatId));
        }
    }
}
