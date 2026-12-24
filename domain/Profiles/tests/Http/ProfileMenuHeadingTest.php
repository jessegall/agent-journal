<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Http;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\StreamJsonDriver;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Http\Extensions\ProfileMenuHeading;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(ProfileMenuHeading::class)]
final class ProfileMenuHeadingTest extends EngineTestCase
{
    use SeedsProfiles;
    use SeedsSecrets;
    use SeedsToolkitImages;

    public function test_a_profile_shows_its_name_its_page_and_what_it_gives_the_agent(): void
    {
        $this->actor();

        $agent = $this->agentOnFullProfile($this->keptAccountId());

        $profile = $this->domain(ProfileMenuHeading::class)->headingOf($agent);

        $this->assertSame('Server keeper', $profile->name);
        $this->assertSame('Development · Addresses 1 · Secrets 1', $profile->line->get());
        $this->assertStringStartsWith(route('profiles.index'), $profile->href->get());
    }

    public function test_an_agent_on_the_users_own_machine_gets_no_image_and_no_addresses_from_its_profile(): void
    {
        $this->actor();

        $agent = $this->agentOnFullProfile($this->accountId());

        $profile = $this->domain(ProfileMenuHeading::class)->headingOf($agent);

        $this->assertSame('Secrets 1', $profile->line->get());
    }

    public function test_an_agent_without_a_profile_shows_that_it_has_none(): void
    {
        $this->actor();

        $profile = $this->domain(ProfileMenuHeading::class)->headingOf($this->agentOn($this->accountId()));

        $this->assertSame(__('profiles.menu_heading.none'), $profile->name);
        $this->assertTrue($profile->line->isEmpty());
        $this->assertTrue($profile->href->isEmpty());
    }

    /**
     * An agent of the account on a profile with an image, an address and a secret.
     */
    private function agentOnFullProfile(string $accountId): AgentContract
    {
        $this->fakeSecrets();

        $agent = $this->agentOn($accountId);

        $profile = $this->profile([
            'name' => 'Server keeper',
            'toolkitImageId' => $this->createImage('Development')->id,
            'access' => [
                'addresses' => [['address' => '203.0.113.7', 'port' => 22]],
                'grants' => [ProfileSecretGrant::KEY => [$this->savedSecret('made-up-value')->id]],
            ],
        ]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId));

        return $agent;
    }

    /**
     * An agent that runs on the account.
     */
    private function agentOn(string $accountId): AgentContract
    {
        return $this->dispatch(new CreateAgentCommand(
            $accountId,
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
        ));
    }

    /**
     * An account whose sign-in the journal keeps, so its agents work in a container.
     */
    private function keptAccountId(): string
    {
        return $this->heldAccount(new ClaudeAccountProvider(), 'Claude');
    }
}
