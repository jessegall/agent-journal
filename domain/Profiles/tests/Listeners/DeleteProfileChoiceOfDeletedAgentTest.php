<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Listeners;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DeleteAgentProfile\DeleteAgentProfileCommand;
use Domain\Profiles\Listeners\DeleteProfileChoiceOfDeletedAgent;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ListenerTest;
use Tests\Support\EngineTestCase;

#[ListenerTest(DeleteProfileChoiceOfDeletedAgent::class)]
#[CommandTest(DeleteAgentProfileCommand::class)]
final class DeleteProfileChoiceOfDeletedAgentTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_a_deleted_agent_leaves_its_profile_which_stays_with_its_other_agents(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agent = $this->terminalAgent();
        $other = $this->terminalAgent();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId));
        $this->dispatch(new AddProfileAgentCommand($profile->id, $other->actorId));

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->assertDatabaseMissing('agent_profiles', ['actor_id' => $agent->actorId]);

        $this->assertDatabaseHas('agent_profiles', [
            'actor_id' => $other->actorId,
            'profile_id' => $profile->id,
        ]);
    }
}
