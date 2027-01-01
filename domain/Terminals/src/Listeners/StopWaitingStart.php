<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentStopRequested;
use Domain\Terminals\Commands\EndFirstStart\EndFirstStartCommand;
use Domain\Terminals\Commands\StopTerminalStart\StopTerminalStartCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Ends the start that waits for an agent someone asked to stop.
 */
final readonly class StopWaitingStart
{
    public function __construct(private CommandBus $commands) {}

    public function handle(AgentStopRequested $event): void
    {
        foreach (TerminalChat::query()->forAgent($event->actorId)->option() as $chat) {
            if ($chat->isWaitingForFirstStart()) {
                $this->commands->dispatch(new EndFirstStartCommand($chat->id));

                continue;
            }

            $this->commands->dispatch(new StopTerminalStartCommand($chat->id));
        }
    }
}
