<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Tests\Support\SeedsProfiles;

#[ToolTest(AddProfileAgentTool::class)]
final class AddProfileAgentToolTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_agent_works_by_the_profile(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agent = $this->agentActor();

        JournalServer::tool(AddProfileAgentTool::class, [
            'profile' => $profile->id,
            'actor' => $agent->actorId(),
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agent_profiles', [
            'profile_id' => $profile->id,
            'actor_id' => $agent->actorId(),
        ]);
    }

    public function test_a_hidden_profile_is_refused(): void
    {
        $this->actor();

        $hidden = $this->hiddenProfile('editor');

        $agent = $this->agentActor();

        JournalServer::tool(AddProfileAgentTool::class, [
            'profile' => $hidden->id,
            'actor' => $agent->actorId(),
        ])->assertHasErrors([__('profiles.refused.added_to_hidden')]);

        $this->assertDatabaseMissing('agent_profiles', ['actor_id' => $agent->actorId()]);
    }
}
