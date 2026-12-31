<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentAccountChosen;
use Domain\Terminals\Commands\RecordAccountChangeWait\RecordAccountChangeWaitCommand;
use Domain\Terminals\Enums\AccountChangeWait;
use Domain\Terminals\Models\TerminalChat;

/**
 * Has the open terminal of an agent change account once one is chosen for it, and no longer once that is undone.
 */
final readonly class FollowChosenAccount
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * Records that the terminal waits for the turn, or for nothing.
     */
    public function handle(AgentAccountChosen $event): void
    {
        foreach (TerminalChat::query()->forAgent($event->actorId)->connected()->option() as $chat) {
            $wait = $this->agents->findFirst(AgentFilters::forActors($event->actorId))
                ->flatMap(static fn (AgentContract $agent): Option => $agent->nextChoice)
                ->map(static fn (): AccountChangeWait => AccountChangeWait::Turn);

            $this->commands->dispatch(new RecordAccountChangeWaitCommand($chat->id, $wait));
        }
    }
}
