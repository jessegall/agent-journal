<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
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

    public function test_the_model_and_effort_change_for_the_next_run(): void
    {
        $agent = $this->agent();
        $data = new UpdateAgentData(model: 'opus', effort: 'high');

        $this->dispatch(new UpdateAgentCommand($this->actor()->getKey(), $agent->id, $data));

        $stored = $this->domain(AgentsStore::class)->findOrFail($agent->id);
        $this->assertSame(['opus', 'high'], [$stored->model, $stored->effort->get()]);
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
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($this->actor())->id);

        return $this->domain(AgentsStore::class)->create($this->actor(), $participant, $this->accountId(), new CreateAgentData('Ada'));
    }
}
