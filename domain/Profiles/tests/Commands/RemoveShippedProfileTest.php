<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\RemoveShippedProfile\RemoveShippedProfileCommand;
use Domain\Profiles\Commands\WriteShippedProfile\WriteShippedProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Models\Profile;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveShippedProfileCommand::class)]
final class RemoveShippedProfileTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_shipped_profile_goes_unless_an_agent_works_by_it(): void
    {
        $this->actor();

        $agent = $this->agentActor();

        foreach (['free', 'taken'] as $key) {
            $this->dispatch(new WriteShippedProfileCommand($key, $this->trial('Read the map.')));

            $ids[$key] = Profile::query()->shippedAs($key)->sole()->id;
        }

        $this->dispatch(new AddProfileAgentCommand($ids['taken'], $agent->actorId()));

        foreach ($ids as $profileId) {
            $this->dispatch(new RemoveShippedProfileCommand($profileId));
        }

        $this->assertDatabaseMissing('profiles', ['id' => $ids['free']]);
        $this->assertDatabaseHas('profiles', ['id' => $ids['taken']]);
    }

    /**
     * The shipped profile as its text says it, with the brief.
     */
    private function trial(string $brief): CreateProfileData
    {
        return CreateProfileData::new(
            name: 'Trial',
            driver: new ClaudeAccountProvider(),
            model: 'sonnet',
            brief: $brief,
        );
    }
}
