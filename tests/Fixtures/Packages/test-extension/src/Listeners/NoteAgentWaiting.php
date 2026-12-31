<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Agents\TurnDeliveryFilters;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;

/**
 * Creates a note when an agent has to wait for a free place to run.
 */
final readonly class NoteAgentWaiting
{
    public function __construct(private AgentsApi $agents, private CommandBus $commands) {}

    /**
     * Creates the note of the agent whose start waits.
     */
    public function handle(AgentStartCreated|AgentStartMoved $event): void
    {
        $filters = AgentStartFilters::forActors($event->actorId)->waitsForPlace();

        if ($this->agents->findAgentStarts($filters)->isEmpty()) {
            return;
        }

        $deliveries = TurnDeliveryFilters::forActors([$event->actorId]);
        $hasMessages = $this->agents->findTurnDeliveries($deliveries)->isNotEmpty();
        $key = $hasMessages ? 'note_of_agent_waiting_with_messages' : 'note_of_agent_waiting';

        foreach ($this->agents->findFirst(AgentFilters::forActors($event->actorId)) as $agent) {
            $line = __("test_extension.{$key}", ['name' => $agent->name]);

            $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
        }
    }
}
