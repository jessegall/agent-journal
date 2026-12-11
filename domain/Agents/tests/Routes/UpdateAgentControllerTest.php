<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Http\Controllers\UpdateAgentController;
use Domain\Agents\Resources\AgentResource;

#[Tests(UpdateAgentController::class)]
final class UpdateAgentControllerTest extends EngineTestCase
{
    public function test_a_post_renames_the_agent_and_goes_back(): void
    {
        $agent = $this->agent();

        $response = $this->from("/agents/{$agent->id}")->post("/agents/{$agent->id}", ['name' => 'Grace']);

        $response->assertRedirect("/agents/{$agent->id}");
        $this->assertDatabaseHas('agents', ['id' => $agent->id, 'name' => 'Grace']);
    }

    private function agent(): AgentResource
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($actor)->id);

        return $this->domain(AgentsStore::class)->create($actor, $participant, new CreateAgentData('Ada'));
    }
}
