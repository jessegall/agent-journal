<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DeleteAgentProfile\DeleteAgentProfileCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteAgentProfileCommand::class)]
final class DeleteAgentProfileTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_an_agent_loses_its_profile_which_stays_with_its_other_agents(): void
    {
        $this->actor();

        $profile = $this->profile();
        $agent = $this->terminalAgent();
        $other = $this->terminalAgent();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId));
        $this->dispatch(new AddProfileAgentCommand($profile->id, $other->actorId));

        $this->dispatch(new DeleteAgentProfileCommand($agent->actorId));

        $this->assertDatabaseMissing('agent_profiles', ['actor_id' => $agent->actorId]);

        $this->assertDatabaseHas('agent_profiles', [
            'actor_id' => $other->actorId,
            'profile_id' => $profile->id,
        ]);
    }
}
