<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Drivers\DriverWorkSignals;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Sessions\Events\DriverRunEnded;
use Domain\Terminals\Commands\DisconnectChatOfEndedRun\DisconnectChatOfEndedRunCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Marks a terminal chat offline once the run its driver reported to ended.
 */
final readonly class DisconnectChatOfEndedRun
{
    public function __construct(
        private CommandBus $commands,
        private DriverWorkSignals $signals,
    ) {}

    /**
     * Disconnects the chat of the ended run, when the run belongs to a connected terminal chat.
     */
    public function handle(DriverRunEnded $event): void
    {
        $this->signals->ended($event->runId);

        foreach (TerminalChat::query()->forRun($event->runId)->connected()->option() as $chat) {
            $this->commands->dispatch(new DisconnectChatOfEndedRunCommand($chat->id, $event->runId));
        }
    }
}
