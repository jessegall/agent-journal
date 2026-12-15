<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\ProfilesApi;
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
            'actor' => $agent->getKey(),
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('agent_profiles', ['profile_id' => $profile->id, 'actor_id' => $agent->getKey()]);
    }

    public function test_a_hidden_profile_is_refused(): void
    {
        $this->actor();

        $data = CreateProfileData::from([
            'name' => 'Editor',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Edit the script.',
        ]);

        $hidden = $this->domain(ProfilesApi::class)->createHidden('editor', $data);
        $agent = $this->agentActor();

        JournalServer::tool(AddProfileAgentTool::class, [
            'profile' => $hidden->id,
            'actor' => $agent->getKey(),
        ])->assertHasErrors([__('profiles.refused.added_to_hidden')]);

        $this->assertDatabaseCount('agent_profiles', 0);
    }
}
