<?php

declare(strict_types=1);

namespace Domain\Agents\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Actors\ActorsStore;
use Domain\Agents\AgentsStore;
use Domain\Agents\Data\CreateAgentData;
use Domain\Agents\Http\Controllers\DeleteAgentController;
use Domain\Agents\Resources\AgentResource;

#[Tests(DeleteAgentController::class)]
final class DeleteAgentControllerTest extends EngineTestCase
{
    public function test_a_post_deletes_the_agent_and_goes_to_the_list(): void
    {
        $agent = $this->agent();

        $response = $this->post("/agents/{$agent->id}/remove");

        $response->assertRedirect('/agents')->assertInertiaFlash('notice', $agent->deletedNotice());
        $this->assertDatabaseMissing('agents', ['id' => $agent->id]);
    }

    private function agent(): AgentResource
    {
        $actor = $this->actor();
        $actors = $this->domain(ActorsStore::class);
        $participant = $actors->findOrFail($actors->create($actor)->id);

        return $this->domain(AgentsStore::class)->create($actor, $participant, new CreateAgentData('Ada'));
    }
}
