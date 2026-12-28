<?php

declare(strict_types=1);

namespace Domain\Secrets\Tests\Support;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Models\User;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\ProfilesDomain;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Secrets\Instructions\SharedSecretsPlaceholder;
use Domain\Secrets\Models\Secret;
use Domain\Secrets\Support\ProfileSecretGrant;
use Domain\Secrets\Support\SharedSecretReader;
use Illuminate\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[TestSubject(ProfileSecretGrant::class)]
final class ProfileSecretGrantTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use OpensSecrets;
    use SeedsAccounts;
    use SeedsProfiles;
    use SeedsSecrets;

    public function test_an_agent_gets_the_value_of_a_secret_shared_with_its_profile(): void
    {
        $this->fakeSecrets();
        $this->withExceptionHandling();

        $value = 'made-up-value';
        $agent = $this->runningAgent();
        $secret = $this->savedSecret($value);
        $profile = $this->profile(['access' => ['grants' => [ProfileSecretGrant::KEY => [$secret->id]]]]);

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertSame($value, $this->open($secret->id)->assertOk()->content());
    }

    public function test_a_secret_shared_with_a_profile_is_for_its_agents_alone(): void
    {
        $this->fakeSecrets();
        $this->actor();

        $secret = $this->savedSecret('made-up-value');
        $agent = $this->agentActor();
        $outsider = $this->agentActor();
        $profile = $this->profile();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));
        $this->share($profile->id, [$secret->id])->assertSessionHasNoErrors();

        $shared = $this->domain(SharedSecretReader::class);
        $placeholder = $this->domain(SharedSecretsPlaceholder::class);

        $this->assertSame([$secret->id], $shared->idsFor($agent->actorId()));
        $this->assertSame([], $shared->idsFor($outsider->actorId()));
        $this->assertStringContainsString(
            "{$secret->name}: `{$secret->token()}`",
            $placeholder->valueFor($agent)->get(),
        );
        $this->assertTrue($placeholder->valueFor($outsider)->isEmpty());
    }

    public function test_a_user_shares_only_their_own_secrets_and_keeps_what_was_shared(): void
    {
        $this->fakeSecrets();
        $owner = $this->actor();
        $this->withExceptionHandling();

        $secret = $this->savedSecret('made-up-value');
        $profile = $this->profile();

        $colleague = $this->newActor();

        $this->signIn($colleague);
        $this->share($profile->id, [$secret->id])->assertSessionHasErrors();

        $this->signIn($owner);
        $this->share($profile->id, [$secret->id])->assertSessionHasNoErrors();

        $this->signIn($colleague);
        $this->share($profile->id, [$secret->id])->assertSessionHasNoErrors();

        $access = Profile::query()->findOrFail($profile->id)->access;

        $this->assertSame([$secret->id], $access->chosenOf(ProfileSecretGrant::KEY));
    }

    public function test_the_choice_is_the_first_secrets_by_name_with_the_chosen_ones(): void
    {
        $this->fakeSecrets();
        $this->actor();
        $this->fullChoiceOfSecrets();

        $last = $this->savedSecret('made-up-value', 'Zoo server');
        $grant = $this->domain(ProfileSecretGrant::class);
        $shown = [];

        $queries = $this->queriesOn('secrets', function () use ($grant, &$shown): void {
            $shown = array_column($grant->options(), 'value');
        });

        $this->assertCount(1, $queries);
        $this->assertCount(Secret::CHOICE_LIMIT, $shown);
        $this->assertNotContains($last->id, $shown);
        $this->assertSame([...$shown, $last->id], array_column($grant->options([$last->id]), 'value'));
        $this->assertSame([$last->id], $grant->offeredAmong([$last->id, 'unknown']));
    }

    public function test_an_agent_puts_no_secret_on_a_profile_and_no_working_agent_on_one_with_a_secret(): void
    {
        $this->fakeSecrets();
        $this->actor();

        $secret = $this->savedSecret('made-up-value');
        $agent = $this->agentActor();
        $access = ['access' => ['grants' => [ProfileSecretGrant::KEY => [$secret->id]]]];

        $this->assertThrows(
            fn () => $this->asActor($agent, fn (): ProfileResource => $this->profile($access)),
            ProfileRefused::class,
        );

        $shared = $this->profile($access);

        $this->assertSame([$secret->id], $shared->grantsOf(ProfileSecretGrant::KEY));

        $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            'chat',
            DriverRun::hashOf('a-token'),
            StreamJsonDriver::class,
        ));

        $this->expectException(ProfileRefused::class);

        $this->asActor($agent, fn () => $this->dispatch(new AddProfileAgentCommand($shared->id, $agent->actorId())));
    }

    /**
     * Lets the user work in the browser from here on.
     */
    private function signIn(User $user): void
    {
        $this->flushSession();
        $this->actingAs($user);
        $this->current()->actAs($user);
    }

    /**
     * Shares the secrets with the profile, as its page does.
     *
     * @param  string  $profileId
     * @param  list<string>  $secretIds
     * @return TestResponse
     */
    private function share(string $profileId, array $secretIds): TestResponse
    {
        return $this->post(route('profiles.update', $profileId), [
            'access' => ['grants' => [ProfileSecretGrant::KEY => $secretIds]],
        ]);
    }
}
