<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests;

use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Mcp\JournalServer;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileAddressData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Mcp\Tools\AddProfileAgentTool;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\UpdateProfileTool;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The addresses a profile may reach: which there may be, and which stay as a user set them.
 */
#[TestSubject(ProfileAddressData::class)]
final class ProfileAddressesTest extends EngineTestCase
{
    use SeedsProfiles;

    /**
     * SSH on one server.
     */
    private const array SERVER = ['address' => '203.0.113.7', 'port' => 22];

    #[DataProvider('publicAddresses')]
    public function test_a_place_on_the_internet_is_taken(string $address): void
    {
        $data = ProfileAddressData::validateAndCreate(['address' => " {$address} ", 'port' => 22]);

        $this->assertSame("{$address}:22", $data->label());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publicAddresses(): array
    {
        return [
            'an address' => ['203.0.113.7'],
            'a range' => ['203.0.113.0/24'],
            'a host name' => ['build.example.com'],
        ];
    }

    #[DataProvider('refusedAddresses')]
    public function test_a_private_address_or_what_is_no_address_is_refused(string $address): void
    {
        $this->expectException(ValidationException::class);

        ProfileAddressData::validateAndCreate(['address' => $address, 'port' => 22]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedAddresses(): array
    {
        return [
            'a private address' => ['10.43.0.10'],
            'a home network' => ['192.168.1.4'],
            'the machine itself' => ['127.0.0.1'],
            'the metadata of a cloud' => ['169.254.169.254'],
            'a private range' => ['172.16.0.0/16'],
            'a range around a private one' => ['172.0.0.0/8'],
            'the whole internet' => ['0.0.0.0/0'],
            'an address of IPv6' => ['2001:db8::1'],
            'a number that leads to the machine itself' => ['2130706433'],
            'a short address' => ['127.1'],
            'a service of the cluster' => ['postgres'],
            'a full name of the cluster' => ['postgres.journal.svc'],
            'a name inside a network' => ['db.internal'],
            'a range that is too long' => ['203.0.113.0/33'],
            'an option of a command' => ['-j'],
            'two at once' => ['203.0.113.7 203.0.113.8'],
        ];
    }

    #[DataProvider('refusedPorts')]
    public function test_a_port_that_does_not_exist_is_refused(int $port): void
    {
        $this->expectException(ValidationException::class);

        ProfileAddressData::validateAndCreate(['address' => '203.0.113.7', 'port' => $port]);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function refusedPorts(): array
    {
        return ['zero' => [0], 'too high' => [65536]];
    }

    public function test_a_user_opens_an_address_and_closes_it_again(): void
    {
        $this->actor();

        $profile = $this->serverProfile();

        $this->assertSame(['203.0.113.7:22'], $this->addressesOf($profile->id));

        $closed = UpdateProfileData::new(access: ProfileAccessData::from());

        $this->dispatch(new UpdateProfileCommand($profile->id, $closed));

        $this->assertSame([], $this->addressesOf($profile->id));
    }

    public function test_an_agent_creates_a_profile_whose_address_waits_for_a_user(): void
    {
        $this->actor();

        $values = [
            'name' => 'Checker',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Check the server.',
            'access' => ['addresses' => [self::SERVER]],
            'reason' => 'Check the server.',
        ];

        $this->asActor($this->agentActor(), static fn () => JournalServer::tool(CreateProfileTool::class, $values))
            ->assertHasNoErrors();

        $profile = Profile::query()->named('Checker')->sole();

        $this->assertSame([], $profile->access->addresses);
        $this->assertSame(['203.0.113.7:22'], $profile->allWaitingAddressRequests()->sole()->addressLabels());
    }

    public function test_an_agent_adds_nothing_to_the_addresses_a_user_opened(): void
    {
        $this->actor();

        $profile = $this->serverProfile();
        $agent = $this->agentOnProfile($profile);
        $wider = ['address' => '203.0.113.0/24', 'port' => 22];

        $this->updateAs($agent, $profile, ['addresses' => [self::SERVER, $wider]])->assertHasNoErrors();

        $request = AddressRequest::query()->sole();

        $this->assertSame(['203.0.113.7:22'], $this->addressesOf($profile->id));
        $this->assertSame(['203.0.113.0/24:22'], $request->addressLabels());
    }

    public function test_what_an_agent_changes_beside_them_leaves_the_addresses_as_they_are(): void
    {
        $this->actor();

        $profile = $this->serverProfile();

        $this->updateAs($this->agentActor(), $profile, ['tools' => ['read']])->assertHasNoErrors();

        $access = Profile::query()->findOrFail($profile->id)->access;

        $this->assertSame('read', $access->tools[0]->value);
        $this->assertSame(['203.0.113.7:22'], $access->addressLabels());
    }

    public function test_a_user_copies_the_addresses_with_the_profile_and_an_agent_does_not(): void
    {
        $this->actor();

        $profile = $this->serverProfile();
        $copy = $this->dispatch(new DuplicateProfileCommand($profile->id));

        $this->assertSame(['203.0.113.7:22'], $this->addressesOf($copy->id));

        $this->expectException(ProfileRefused::class);

        $this->asActor(
            $this->agentActor(),
            fn () => $this->dispatch(new DuplicateProfileCommand($profile->id)),
        );
    }

    public function test_an_agent_moves_neither_itself_nor_another_working_agent_onto_a_profile_with_addresses(): void
    {
        $this->actor();

        $profile = $this->serverProfile();
        $agent = $this->workingAgent();
        $other = $this->workingAgent();

        foreach ([$agent, $other] as $moved) {
            $this->asActor($agent, static fn () => JournalServer::tool(AddProfileAgentTool::class, [
                'profile' => $profile->id,
                'actor' => $moved->actorId(),
            ]))->assertHasErrors([__('profiles.refused.moved_by_agent', ['name' => 'Worker'])]);
        }

        $this->assertDatabaseCount('agent_profiles', 0);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertDatabaseCount('agent_profiles', 1);
    }

    public function test_an_agent_moves_no_working_agent_onto_a_profile_that_opens_addresses(): void
    {
        $this->actor();

        $profile = $this->profile(['access' => ['canOpenAddresses' => true]]);
        $agent = $this->workingAgent();

        $this->asActor($agent, static fn () => JournalServer::tool(AddProfileAgentTool::class, [
            'profile' => $profile->id,
            'actor' => $agent->actorId(),
        ]))->assertHasErrors([__('profiles.refused.moved_by_agent', ['name' => 'Worker'])]);
    }

    /**
     * A profile a user opened SSH on one server for.
     */
    private function serverProfile(): ProfileResource
    {
        return $this->profile(['access' => ['addresses' => [self::SERVER]]]);
    }

    /**
     * An agent that works by the profile.
     */
    private function agentOnProfile(ProfileResource $profile): Actor
    {
        $agent = $this->agentActor();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        return $agent;
    }

    /**
     * An agent that has started.
     */
    private function workingAgent(): Actor
    {
        $agent = $this->agentActor();
        $tokenHash = DriverRun::hashOf($agent->actorId());

        $this->dispatch(
            new CreateDriverRunCommand(
                $agent->actorId(),
                'chat',
                $tokenHash,
                AppServerDriver::class,
                workingFolder: None::create(),
            ),
        );

        return $agent;
    }

    /**
     * What the tool answers an agent that changes what the profile may use.
     *
     * @param  Actor  $agent
     * @param  ProfileResource  $profile
     * @param  array<string, mixed>  $access
     * @return mixed
     */
    private function updateAs(Actor $agent, ProfileResource $profile, array $access): mixed
    {
        return $this->asActor($agent, static fn () => JournalServer::tool(UpdateProfileTool::class, [
            'profile' => $profile->id,
            'access' => $access,
            'reason' => 'Check the server.',
        ]));
    }

    /**
     * The addresses the profile may reach now.
     *
     * @param  string  $profileId
     * @return list<string>
     */
    private function addressesOf(string $profileId): array
    {
        return Profile::query()->findOrFail($profileId)->access->addressLabels();
    }
}
