<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Events\AgentDeleted;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[Tests(DeleteAgentCommand::class)]
final class DeleteAgentTest extends EngineTestCase
{
    public function test_the_agent_goes_and_its_actor_stays(): void
    {
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($this->actor())->id);
        $agent = $this->domain(AgentsStore::class)->create($this->actor(), $participant, $this->accountId(), new CreateAgentData('Ada'));
        $this->recordEvents();

        $this->dispatch(new DeleteAgentCommand($this->actor()->getKey(), $agent->id));

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertDatabaseHas('actors', ['id' => $participant->getKey()]);
        $this->assertRaised(AgentDeleted::class, fn (AgentDeleted $event) => $event->actorId === $participant->getKey());
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->assertThrows(
            fn () => $this->dispatch(new DeleteAgentCommand($this->actor()->getKey(), '01JABCDEFGHJKMNPQRSTVWXYZ0')),
            ModelNotFoundException::class,
        );
    }
}
