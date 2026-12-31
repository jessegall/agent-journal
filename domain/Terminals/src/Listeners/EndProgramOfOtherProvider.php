<?php

declare(strict_types=1);

namespace Domain\Terminals\Listeners;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentSwitched;
use Domain\Terminals\Models\TerminalChat;
use Domain\Terminals\Support\WantedStarts;

/**
 * Has the program of an agent without a terminal end after its turn once the agent moved to another provider, so the next
 * message starts the program of that one.
 */
final readonly class EndProgramOfOtherProvider
{
    public function __construct(private AgentsApi $agents, private WantedStarts $wanted) {}

    /**
     * Asks the program to end when it is of another provider than the agent now works on.
     */
    public function handle(AgentSwitched $event): void
    {
        foreach (TerminalChat::query()->forAgent($event->actorId)->connected()->option() as $chat) {
            $agent = $this->agents->findFirst(AgentFilters::forActors($event->actorId))->get();

            $run = $chat->driverRun;
            $isOfOther = $run->driver::provider() !== $agent->driver::provider();

            if ($isOfOther && $run->spansItsWork()) {
                $this->wanted->askToLeave($run->id);
            }
        }
    }
}
