<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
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

        $this->assertDatabaseHas('agent_profiles', [
            'profile_id' => $profile->id,
            'actor_id' => $agent->getKey(),
        ]);
    }

    public function test_a_hidden_profile_is_refused(): void
    {
        $this->actor();

        $hidden = $this->domain(ProfilesApi::class)->createHidden(
            'editor',
            name: 'Editor',
            program: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: 'Edit the script.',
        );

        $agent = $this->agentActor();

        JournalServer::tool(AddProfileAgentTool::class, [
            'profile' => $hidden->id,
            'actor' => $agent->getKey(),
        ])->assertHasErrors([__('profiles.refused.added_to_hidden')]);

        $this->assertDatabaseCount('agent_profiles', 0);
    }
}
