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
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileMenuHeading::class)]
final class ProfileMenuHeadingTest extends EngineTestCase
{
    use SeedsProfiles;
    use SeedsToolkitImages;

    public function test_a_profile_shows_its_name_its_page_and_what_it_gives_the_agent(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->heldAccount(new ClaudeAccountProvider(), 'Claude'));

        $given = $this->profile([
            'name' => 'Server keeper',
            'toolkitImageId' => $this->createImage('Development')->id,
            'access' => ['addresses' => [['address' => '203.0.113.7', 'port' => 22]]],
        ]);

        $this->dispatch(new AddProfileAgentCommand($given->id, $agent->actorId));

        $profile = $this->domain(ProfileMenuHeading::class)->headingOf($agent);

        $this->assertSame('Server keeper', $profile->name);
        $this->assertSame('Development · Network access 1', $profile->line->get());
        $this->assertStringStartsWith(route('profiles.index'), $profile->href->get());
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
     * An agent that runs on the account.
     */
    private function agentOn(string $accountId): AgentContract
    {
        return $this->dispatch(new CreateAgentCommand(
            $accountId,
            CreateAgentData::new(driver: StreamJsonDriver::class, model: 'haiku', effort: 'low', name: 'Ada'),
        ));
    }
}
