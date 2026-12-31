<?php

declare(strict_types=1);

namespace Domain\TestExtension\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\AgentStartFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentStartCreated;
use Domain\Core\Agents\Events\AgentStartMoved;
use Domain\Core\Agents\Resources\AgentStartResource;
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
        $starts = $this->agents->findAgentStarts(AgentStartFilters::forActors($event->actorId));
        $isWaiting = $starts->contains(static fn (AgentStartResource $start): bool => $start->waitsForPlace());

        if (! $isWaiting) {
            return;
        }

        foreach ($this->agents->findFirst(AgentFilters::forActors($event->actorId)) as $agent) {
            $line = __('test_extension.note_of_agent_waiting', ['name' => $agent->name]);

            $this->commands->dispatch(new CreateTestNoteCommand(CreateNoteData::new($line)));
        }
    }
}
