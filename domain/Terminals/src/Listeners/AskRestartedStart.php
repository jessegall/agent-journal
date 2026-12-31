<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\Events\AgentRestarted;
use Domain\Terminals\Commands\ForgetStartFailure\ForgetStartFailureCommand;
use Domain\Terminals\Commands\WantTerminalStart\WantTerminalStartCommand;
use Domain\Terminals\Models\TerminalChat;

/**
 * Asks for the start of an agent the journal starts again, which the failure of its last program does not hold back.
 */
final readonly class AskRestartedStart
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Asks for a chat of no agent above; a child is started beside the terminal of its parent.
     */
    public function handle(AgentRestarted $event): void
    {
        foreach (TerminalChat::query()->forAgent($event->actorId)->option() as $chat) {
            if ($chat->parent_actor_id->isEmpty()) {
                $this->commands->dispatch(new ForgetStartFailureCommand($chat->id));
                $this->commands->dispatch(new WantTerminalStartCommand($chat->id));
            }
        }
    }
}
