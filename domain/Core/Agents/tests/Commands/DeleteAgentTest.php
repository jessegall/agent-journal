<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsStore;
use Domain\Core\Agents\AgentsStore;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Events\AgentDeleted;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[Tests(DeleteAgentCommand::class)]
final class DeleteAgentTest extends EngineTestCase
{
    public function test_the_agent_goes_and_its_actor_stays(): void
    {
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->domain(AgentsStore::class)->create($participant, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $this->recordEvents();

        $this->dispatch(new DeleteAgentCommand($agent->id));

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertDatabaseHas('actors', ['id' => $participant->getKey()]);
        $this->assertRaised(AgentDeleted::class, fn (AgentDeleted $event) => $event->actorId === $participant->getKey());
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->assertThrows(
            fn () => $this->dispatch(new DeleteAgentCommand('01JABCDEFGHJKMNPQRSTVWXYZ0')),
            ModelNotFoundException::class,
        );
    }
}
