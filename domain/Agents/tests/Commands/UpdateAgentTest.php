<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsDomain;
use Domain\Agents\AgentsDomain;
use Domain\Agents\Commands\UpdateAgent\UpdateAgentCommand;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Data\UpdateAgentData;
use Domain\Agents\Events\AgentUpdated;
use Domain\Agents\Exceptions\AgentRefused;
use Domain\Agents\Resources\AgentResource;

#[Tests(UpdateAgentCommand::class)]
final class UpdateAgentTest extends EngineTestCase
{
    public function test_only_the_name_changes(): void
    {
        $agent = $this->agent();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateAgentCommand($this->actor()->getKey(), $agent->id, new UpdateAgentData('Grace')));

        $this->assertSame([$agent->number, $agent->actorId, 'Grace'], [$updated->number, $updated->actorId, $updated->name]);
        $this->assertRaised(AgentUpdated::class);
    }

    public function test_the_same_name_changes_nothing(): void
    {
        $agent = $this->agent();
        $this->recordEvents();

        $this->dispatch(new UpdateAgentCommand($this->actor()->getKey(), $agent->id, new UpdateAgentData('Ada')));

        $this->assertNotRaised(AgentUpdated::class);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $agent = $this->agent();
        $command = new UpdateAgentCommand($this->actor()->getKey(), $agent->id, new UpdateAgentData(''));

        $this->assertThrows(fn () => $this->dispatch($command), AgentRefused::class);
        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Ada']);
    }

    private function agent(): AgentResource
    {
        $actors = $this->domain(ActorsDomain::class);
        $participant = $actors->findOrFail($actors->create($this->actor())->id);

        return $this->domain(AgentsDomain::class)->create($this->actor(), $participant, new CreateAgentData('Ada'));
    }
}
