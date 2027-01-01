<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use Throwable;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Some;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends each wait for a first start that no program took within a day.
 */
#[RunEvery(5)]
final class EndOverdueFirstStarts implements BusMessage, ShouldQueue
{
    /**
     * The most waits ended in one round; the rest follows the next one.
     */
    private const int ROUND_LIMIT = 50;

    public function handle(CommandBus $commands): void
    {
        $chatIds = TerminalChat::query()->overdueForFirstStart()->limit(self::ROUND_LIMIT)->pluck('id');
        $reason = new Some(__('terminals.chat_notice.first_start_overdue'));

        foreach ($chatIds as $chatId) {
            // One that can't be ended stays for the next round and never keeps the others waiting.
            try {
                $commands->dispatch(new EndFirstStartCommand($chatId, $reason));
            } catch (Throwable $failure) {
                report($failure);
            }
        }
    }
}
