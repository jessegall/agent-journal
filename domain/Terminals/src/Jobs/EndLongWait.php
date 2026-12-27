<?php

declare(strict_types=1);

namespace Domain\Terminals\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use Domain\Terminals\Commands\WithdrawTerminalChatContinuation\WithdrawTerminalChatContinuationCommand;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Delay;

/**
 * Ends the wait of a terminal nobody allowed in time, so its chat no longer shows it.
 */
#[Delay(TerminalChat::CONTINUE_MINUTES * 60)]
final readonly class EndLongWait implements Job, ShouldQueue
{
    public function __construct(public string $terminalChatId, public string $secretDigest) {}

    /**
     * Ends the wait of this terminal once its time is over; one that took up the chat or requested again meanwhile is left
     * alone.
     */
    public function handle(CommandBus $commands): void
    {
        $chat = TerminalChat::findById($this->terminalChatId);

        if ($chat->filter(static fn (TerminalChat $chat): bool => $chat->isWaitOver())->isDefined()) {
            $commands->dispatch(
                new WithdrawTerminalChatContinuationCommand($this->terminalChatId, $this->secretDigest),
            );
        }
    }
}
