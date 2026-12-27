<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Mcp\Tools\DeleteProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfilePolicy::class)]
final class ProfilePolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsProfiles;

    /**
     * An address outside the web, as an agent requests it.
     */
    private const array ADDRESS = ['address' => '203.0.113.7', 'port' => 22];

    public function test_a_profile_is_changed_by_its_owners_and_not_by_the_agents_below_them(): void
    {
        $this->assertOnlyForOwners(UpdateProfileTool::class, fn (): array => [
            'profile' => $this->profile()->id,
            'brief' => 'Review what others wrote.',
        ]);
    }

    public function test_an_agent_deletes_no_profile_of_another(): void
    {
        $this->assertRefusesStrangers(DeleteProfileTool::class, fn (): array => ['profile' => $this->profile()->id]);
    }

    public function test_an_agent_works_by_the_profile_of_another_and_requests_an_address_for_it_alone(): void
    {
        $this->actor();

        $worker = $this->agentActor();
        $profile = $this->asActor($this->agentActor(), $this->profile(...));

        $this->useToolOf(AddProfileAgentTool::class, $this->agentActor(), [
            'profile' => $profile->id,
            'actor' => $worker->actorId(),
        ])->assertHasNoErrors();

        $this->requestAddress($worker, $profile)->assertHasNoErrors();
        $this->requestAddress($worker, $profile, ['brief' => 'Do as you like.'])->assertHasErrors();
        $this->requestAddress($this->agentActor(), $profile)->assertHasErrors();

        $this->assertSame(1, AddressRequest::query()->count());
    }

    /**
     * What the tool answers the agent that requests the address for the profile, with more changes beside it.
     *
     * @param  array<string, mixed>  $changes
     */
    private function requestAddress(Actor $agent, ProfileResource $profile, array $changes = []): mixed
    {
        return $this->useToolOf(UpdateProfileTool::class, $agent, [
            'profile' => $profile->id,
            'access' => ['addresses' => [self::ADDRESS]],
            'reason' => 'The server is there.',
            ...$changes,
        ]);
    }
}
