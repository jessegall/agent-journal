<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\DriverProcessOptions;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Support\ProfileAddressExtension;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileAddressExtension::class)]
final class ProfileAddressExtensionTest extends EngineTestCase
{
    use SeedsProfiles;

    /**
     * Two addresses of a profile.
     */
    private const array ADDRESSES = [
        ['address' => '203.0.113.7', 'port' => 22],
        ['address' => 'db.example.com', 'port' => 5432],
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_container_of_an_agent_names_the_addresses_of_its_profile(): void
    {
        $agent = $this->agentWith(['addresses' => self::ADDRESSES]);

        $this->assertSame(
            [ContainerStart::OPEN_ADDRESSES_ANNOTATION => '203.0.113.7:22 db.example.com:5432'],
            $this->containerOf($agent)->annotations,
        );
    }

    public function test_the_container_of_an_agent_on_another_profile_or_on_none_names_nothing(): void
    {
        $this->agentWith(['addresses' => self::ADDRESSES]);

        $this->assertSame([], $this->containerOf($this->agentWith([]))->annotations);
        $this->assertSame([], $this->containerOf($this->agentActor())->annotations);
    }

    public function test_a_removed_address_makes_another_container(): void
    {
        $profile = $this->profile(['access' => ['addresses' => self::ADDRESSES]]);
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $before = $this->containerOf($agent);
        $closed = UpdateProfileData::new(access: ProfileAccessData::from());

        $this->dispatch(new UpdateProfileCommand($profile->id, $closed));

        $after = $this->containerOf($agent);

        $this->assertSame([], $after->annotations);
        $this->assertNotSame($before->digest(), $after->digest());
    }

    /**
     * An agent on a profile of its own with the access.
     *
     * @param  array<string, mixed>  $access
     * @return Actor
     */
    private function agentWith(array $access): Actor
    {
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($this->profile(['access' => $access])->id, $agent->actorId()));

        return $agent;
    }

    /**
     * The container the agent's next turn runs in.
     */
    private function containerOf(Actor $agent): ContainerStart
    {
        $start = new DriverProcessOptions($agent->actorId(), 'claude', [], '/projects/scratch');
        $container = new ContainerStart('agent-image', 'agent', ['sleep']);

        return $this->app->make(ProfileAddressExtension::class)->extend($container, $start);
    }
}
