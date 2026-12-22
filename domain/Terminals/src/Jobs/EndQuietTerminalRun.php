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
    /**
     * The most chats ended in one round; the rest follows the next minute.
     */
    private const int ROUND_LIMIT = 100;

    /**
     * Ends the run of each connected terminal that went quiet, in one round.
     */
    public function handle(CommandBus $commands): void
    {
        $chatIds = TerminalChat::query()
            ->quietConnectedSince(now())
            ->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->pluck('id');

        foreach ($chatIds as $chatId) {
            $commands->dispatch(new EndQuietTerminalRunCommand($chatId));
        }
    }
}
