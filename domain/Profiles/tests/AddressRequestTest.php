<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests;

use App\Mcp\JournalServer;
use Closure;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;
use Domain\Profiles\Mcp\Tools\IndexProfilesTool;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\AddressPermission;
use Domain\Profiles\Tests\Support\SeedsAddressRequests;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Addresses an agent adds to a profile: requested without the permission to open them, open at once with it.
 */
#[TestSubject(AddressPermission::class)]
final class AddressRequestTest extends EngineTestCase
{
    use SeedsAddressRequests;

    public function test_a_new_address_waits_for_a_user_while_the_rest_of_the_change_is_saved(): void
    {
        $this->startOnProfile(['folders' => ['docs']]);

        $this->sendAccess(['tools' => ['read'], 'addresses' => [self::SERVER]])->assertHasNoErrors();

        $access = Profile::query()->findOrFail($this->profileId)->access;
        $request = AddressRequest::query()->sole();

        $this->assertSame([], $access->addresses);
        $this->assertSame('read', $access->tools[0]->value);
        $this->assertSame(['docs'], $access->folders);

        $this->assertSame(AddressRequestStatus::Waiting, $request->status);
        $this->assertSame($this->agent->actorId(), $request->actor_id);
        $this->assertSame(['203.0.113.7:22'], $request->addressLabels());
        $this->assertSame(self::REASON, $request->reason);

        JournalServer::tool(IndexProfilesTool::class, [])
            ->assertSee(['"addresses":[]', '"waitingAddressRequests":1', '"canOpenAddresses":false']);
    }

    public function test_a_request_needs_a_reason_and_changes_nothing_without_one(): void
    {
        $this->startOnProfile();

        $this->sendAccess(['tools' => ['read'], 'addresses' => [self::SERVER]], '')->assertHasErrors([
            __('profiles.refused.addresses_without_reason', ['addresses' => '203.0.113.7:22']),
        ]);

        $this->assertDatabaseCount('profile_address_requests', 0);
        $this->assertSame([], Profile::query()->findOrFail($this->profileId)->access->tools);
    }

    public function test_listing_profiles_counts_waiting_requests_without_loading_them(): void
    {
        $this->requestedServer();
        $loaded = 0;
        AddressRequest::retrieved(static function () use (&$loaded): void {
            $loaded++;
        });

        JournalServer::tool(IndexProfilesTool::class, [])->assertSee('"waitingAddressRequests":1');

        $this->assertSame(0, $loaded);
    }

    public function test_the_same_request_twice_is_one_and_another_agent_joins_it(): void
    {
        $request = $this->requestedServer();
        $other = $this->agentActor();
        $addresses = ['addresses' => [self::SERVER]];

        $this->sendAccess($addresses)->assertHasNoErrors();
        $this->sendAccessAs($other, $this->chatWith($other), $addresses)->assertHasNoErrors();

        $this->assertDatabaseCount('profile_address_requests', 1);
        $this->assertSame([$this->agent->actorId(), $other->actorId()], $request->fresh()?->requesterActorIds());
    }

    public function test_a_request_that_waits_ends_when_the_user_opens_its_address_by_hand(): void
    {
        Queue::fake([StartWithNotice::class]);

        $request = $this->requestedServer();
        $opened = UpdateProfileData::new(access: ProfileAccessData::from(['addresses' => [self::SERVER]]));

        $this->dispatch(new UpdateProfileCommand($this->profileId, $opened));

        $this->assertSame(AddressRequestStatus::Allowed, $request->fresh()?->status);
    }

    public function test_an_agent_takes_no_address_away(): void
    {
        $build = ['address' => 'build.example.com', 'port' => 22];

        $this->startOnProfile(['addresses' => [self::SERVER, $build]]);

        $this->sendAccess(['addresses' => [$build]])->assertHasErrors([
            __('profiles.refused.addresses_of_user', ['name' => 'Worker', 'addresses' => '203.0.113.7:22']),
        ]);

        $this->assertCount(2, $this->openAddresses());
    }

    public function test_a_private_address_is_not_even_requested(): void
    {
        $this->startOnProfile();

        $this->sendAccess(['addresses' => [['address' => '10.43.0.10', 'port' => 22]]])->assertHasErrors();

        $this->assertDatabaseCount('profile_address_requests', 0);
    }

    public function test_with_the_permission_an_agent_opens_and_closes_addresses_on_its_own_profile_and_on_others(): void
    {
        $this->startOnProfile(['canOpenAddresses' => true]);

        $other = $this->profile(['name' => 'Other']);

        foreach ([$this->profileId, $other->id] as $profileId) {
            $this->profileId = $profileId;

            $this->sendAccess(['addresses' => [self::SERVER]], '')->assertHasNoErrors();
            $this->assertSame(['203.0.113.7:22'], $this->openAddresses());

            $this->sendAccess(['tools' => ['read', 'write']])->assertHasNoErrors();
            $this->assertSame(['203.0.113.7:22'], $this->openAddresses());

            $this->sendAccess(['addresses' => []])->assertHasNoErrors();
            $this->assertSame([], $this->openAddresses());
        }

        $this->createProfileAsAgent(['addresses' => [self::SERVER]])->assertHasNoErrors();

        $made = Profile::query()->named('Checker')->sole()->access;

        $this->assertSame(['203.0.113.7:22'], $made->addressLabels());
        $this->assertFalse($made->canOpenAddresses);
        $this->assertDatabaseCount('profile_address_requests', 0);
    }

    public function test_with_the_permission_a_private_address_stays_closed(): void
    {
        $this->startOnProfile(['canOpenAddresses' => true]);

        $this->sendAccess(['addresses' => [['address' => '192.168.1.4', 'port' => 22]]])->assertHasErrors();

        $this->assertSame([], $this->openAddresses());
    }

    public function test_no_tool_takes_the_permission_from_an_agent(): void
    {
        foreach ([[], ['canOpenAddresses' => true]] as $access) {
            $this->startOnProfile($access);

            $this->sendAccess(['canOpenAddresses' => $access === []])->assertHasErrors();
            $this->createProfileAsAgent(['canOpenAddresses' => true])->assertHasErrors();

            $this->assertSame($access !== [], $this->hasPermission($this->profileId));
        }

        $this->assertDatabaseMissing('profiles', ['name' => 'Checker']);
    }

    public function test_no_agent_gives_the_permission_to_itself_or_to_another_profile(): void
    {
        foreach ([[], ['canOpenAddresses' => true]] as $access) {
            $this->startOnProfile($access);

            $secondId = $this->profile(['name' => 'Other'])->id;

            $this->assertPermissionRefused('Other', fn () => $this->dispatch(self::givePermissionTo($secondId)));
            $this->assertFalse($this->hasPermission($secondId));

            $this->assertPermissionRefused('Checker', fn () => $this->profile([
                'name' => 'Checker',
                'access' => ['canOpenAddresses' => true],
            ]));
        }

        $this->startOnProfile();

        $this->assertPermissionRefused('Worker', fn () => $this->dispatch(self::givePermissionTo($this->profileId)));
        $this->assertFalse($this->hasPermission($this->profileId));
        $this->assertDatabaseMissing('profiles', ['name' => 'Checker']);
    }

    public function test_an_agent_copies_no_profile_with_the_permission(): void
    {
        $this->startOnProfile(['canOpenAddresses' => true]);

        $this->expectException(ProfileRefused::class);

        $this->asActor($this->agent, fn () => $this->dispatch(new DuplicateProfileCommand($this->profileId)));
    }

    /**
     * What the agent gets when it creates a profile that allows this.
     *
     * @param  array<string, mixed>  $access
     * @return TestResponse
     */
    private function createProfileAsAgent(array $access): TestResponse
    {
        return $this->asActor($this->agent, static fn (): TestResponse => JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Checker',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Read the logs.',
            'access' => $access,
        ]));
    }

    /**
     * Turns the permission on for a profile.
     */
    private static function givePermissionTo(string $profileId): UpdateProfileCommand
    {
        return new UpdateProfileCommand(
            $profileId,
            UpdateProfileData::new(access: ProfileAccessData::from(['canOpenAddresses' => true])),
        );
    }

    /**
     * Whether the agents of the profile may open addresses now.
     */
    private function hasPermission(string $profileId): bool
    {
        return Profile::query()->findOrFail($profileId)->access->canOpenAddresses;
    }

    /**
     * Checks that the agent is refused, with the profile on which a user turns the permission on.
     *
     * @param  string  $name
     * @param  Closure(): mixed  $change
     * @return void
     */
    private function assertPermissionRefused(string $name, Closure $change): void
    {
        try {
            $this->asActor($this->agent, $change);
        } catch (ProfileRefused $refused) {
            $this->assertSame(
                __('profiles.refused.address_permission_of_user', ['name' => $name]),
                $refused->getMessage(),
            );

            return;
        }

        $this->fail('The agent turned the permission on.');
    }
}
