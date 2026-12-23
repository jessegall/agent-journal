<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Drivers\Claude\TerminalDriver;
use App\Engine\Drivers\Contracts\Driver;
use Domain\Chat\Support\AgentProfileReader;
use Domain\Core\Agents\Commands\CreateAgent\CreateAgentCommand;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Data\CreateAgentData;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Tests\Support\SeedsSecrets;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AgentProfileReader::class)]
final class AgentProfileReaderTest extends EngineTestCase
{
    use SeedsProfiles;
    use SeedsSecrets;
    use SeedsToolkitImages;

    public function test_a_profile_shows_its_name_its_page_and_what_it_gives_the_agent(): void
    {
        $agent = $this->agentOnFullProfile(StreamJsonDriver::class);

        $profile = $this->domain(AgentProfileReader::class)->profileOf($agent);

        $this->assertSame('Server keeper', $profile->name);
        $this->assertSame('Development · Addresses 1 · Secrets 1', $profile->line->get());
        $this->assertStringStartsWith(route('profiles.index'), $profile->href->get());
    }

    public function test_an_agent_on_the_users_own_machine_gets_no_image_and_no_addresses_from_its_profile(): void
    {
        $agent = $this->agentOnFullProfile(TerminalDriver::class);

        $profile = $this->domain(AgentProfileReader::class)->profileOf($agent);

        $this->assertSame('Secrets 1', $profile->line->get());
    }

    public function test_an_agent_without_a_profile_shows_that_it_has_none(): void
    {
        $this->actor();

        $profile = $this->domain(AgentProfileReader::class)->profileOf($this->agentOn(StreamJsonDriver::class));

        $this->assertSame(__('chat.agent_profile.none'), $profile->name);
        $this->assertTrue($profile->line->isEmpty());
        $this->assertTrue($profile->href->isEmpty());
    }

    /**
     * An agent on a profile with an image, an address and a secret.
     *
     * @param  class-string<Driver>  $driver
     * @return AgentContract
     */
    private function agentOnFullProfile(string $driver): AgentContract
    {
        $this->fakeSecrets();
        $this->actor();

        $agent = $this->agentOn($driver);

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
     * An agent that runs on the driver.
     *
     * @param  class-string<Driver>  $driver
     * @return AgentContract
     */
    private function agentOn(string $driver): AgentContract
    {
        return $this->dispatch(new CreateAgentCommand(
            $this->accountId(),
            CreateAgentData::new(driver: $driver, model: 'haiku', effort: 'low', name: 'Ada'),
        ));
    }
}
