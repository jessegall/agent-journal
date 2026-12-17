<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Core\Agents\Events\AgentDeleted;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(DeleteAgentCommand::class)]
final class DeleteAgentTest extends EngineTestCase
{
    public function test_the_agent_goes_and_its_actor_stays(): void
    {
        $actors = $this->domain(ActorsApi::class);
        $participant = $actors->findOrFail($actors->create()->id);

        $agent = $this->domain(AgentsApi::class)->create($participant, $this->accountId(), CreateAgentData::from([
            'name' => 'Ada',
            'driver' => StreamJsonDriver::class,
            'model' => 'haiku',
            'effort' => 'low',
        ]));

        $this->recordEvents();

        $this->dispatch(new DeleteAgentCommand($agent->id));

        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
        $this->assertTrue($this->domain(ActorsApi::class)->find($participant->getKey())->isDefined());
        $this->assertRaised(AgentDeleted::class, fn (AgentDeleted $event) => $event->actorId === $participant->getKey());
        $this->assertDatabaseHas('actor_frames', ['actor_id' => $participant->getKey()]);
    }

    public function test_an_unknown_agent_is_not_found(): void
    {
        $this->assertThrows(
            fn () => $this->dispatch(new DeleteAgentCommand('01JABCDEFGHJKMNPQRSTVWXYZ0')),
            ModelNotFoundException::class,
        );
    }
}
