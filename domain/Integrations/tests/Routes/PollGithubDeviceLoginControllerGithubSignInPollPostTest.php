<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Http\Data\DeviceLoginStatus;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubRepositoryClient;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-sign-in-poll')]
final class PollGithubDeviceLoginControllerGithubSignInPollPostTest extends GuardedRouteEntryTestCase
{
    use UsesTemporaryRootFolders;

    private const string TOKEN = 'gho_deviceflowtest';

    private const string TOKEN_ENDPOINT = 'github.com/login/oauth/access_token';

    private CarbonImmutable $started;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useTemporaryFolderFor(RootFolder::IntegrationCredentials);
        $this->started = CarbonImmutable::parse('2026-12-06T09:00:00Z');
        $this->journal->useServerClockAt($this->started);
    }

    public function test_github_can_slow_validations_before_confirming_the_account(): void
    {
        $this->journal->owner();
        $attempt = ['attemptId' => $this->beginLogin('Owner')];
        Http::fake([self::TOKEN_ENDPOINT => Http::sequence()
            ->push(['error' => 'slow_down', 'interval' => 10])
            ->push(['access_token' => self::TOKEN])]);
        $this->fakeAccount();
        $this->actingAs($this->journal->ownerUser());
        $address = route('integrations.github-sign-in-poll');

        $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 5]);
        $this->journal->moveServerClockTo($this->started->addSeconds(5));
        $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 10]);
        $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 10]);
        $this->journal->moveServerClockTo($this->started->addSeconds(15));
        $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => true, 'waitSeconds' => 0]);

        $account = $this->app->make(GithubRepositoryClient::class)->connectedAccountOf($this->journal->actorCalled('Owner'));
        $this->assertSame('octo-owner', $account->login);
        $this->assertDatabaseMissing('integration_accounts', ['credential_ref' => self::TOKEN]);
    }

    public function test_a_connected_sign_in_replies_with_its_result_again_without_a_second_exchange(): void
    {
        $this->journal->owner();
        $attempt = ['attemptId' => $this->beginLogin('Owner')];
        Http::fake([self::TOKEN_ENDPOINT => Http::response(['access_token' => self::TOKEN])]);
        $this->fakeAccount();
        $this->actingAs($this->journal->ownerUser());
        $this->journal->moveServerClockTo($this->started->addSeconds(5));
        $address = route('integrations.github-sign-in-poll');

        $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => true]);
        $again = $this->postJson($address, $attempt)->assertOk()->assertJson(['isConnected' => true]);

        $this->assertStringContainsString('no-store', (string) $again->headers->get('Cache-Control'));
        $exchanges = Http::recorded(fn (Request $request) => str_contains($request->url(), self::TOKEN_ENDPOINT));
        $this->assertCount(1, $exchanges);
    }

    public function test_an_unknown_sign_in_has_ended(): void
    {
        $this->journal->owner();
        $this->beginLogin('Owner');
        $this->actingAs($this->journal->ownerUser());
        $address = route('integrations.github-sign-in-poll');

        $this->postJson($address, ['attemptId' => '0b9c4f4e-5a54-4d3f-9b1a-6f0a3c2d1e00'])->assertOk()
            ->assertExactJson(DeviceLoginStatus::restart()->toArray());
    }

    public function test_a_malformed_sign_in_id_is_refused(): void
    {
        $this->journal->owner();
        $this->actingAs($this->journal->ownerUser());

        $this->postJson(route('integrations.github-sign-in-poll'), ['attemptId' => 'not-an-id'])
            ->assertUnprocessable()->assertJsonValidationErrors('attemptId', 'fields');
    }

    public function test_cancelling_one_sign_in_leaves_the_other_running(): void
    {
        $this->journal->owner();
        $first = ['attemptId' => $this->beginLogin('Owner')];
        $second = ['attemptId' => $this->beginLogin('Owner')];
        $this->actingAs($this->journal->ownerUser());
        $address = route('integrations.github-sign-in-poll');

        $this->postJson(route('integrations.github-sign-in-cancel'), $first)->assertOk()
            ->assertExactJson(DeviceLoginStatus::restart()->toArray());

        $this->postJson($address, $first)->assertOk()->assertExactJson(DeviceLoginStatus::restart()->toArray());
        $this->postJson($address, $second)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 5]);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $attemptId = $this->beginLogin('Owner');
        $journal->moveServerClockTo($this->started->addSeconds(5));
        Http::fake([self::TOKEN_ENDPOINT => Http::response(['access_token' => self::TOKEN])]);
        $this->fakeAccount();

        return RouteCall::as(Caller::User)
            ->payload(['attemptId' => $attemptId])
            ->expects(ConnectGithubAccountCommand::class)
            ->reply(ConnectGithubAccountCommand::class, RecordIdentity::read(new IntegrationAccount()->getMorphClass(), '01m8xmc94dngz5f91jwfys3r3n'))
            ->hiddenFrom('Member');
    }

    private function beginLogin(string $owner): string
    {
        config(['services.github.client_id' => 'recorded-client']);
        Http::fake(['github.com/login/device/code' => Http::response([
            'device_code' => 'recorded-device-secret',
            'user_code' => 'WDJB-MJHT',
            'expires_in' => 900,
            'interval' => 5,
        ])]);

        return $this->app->make(GithubDeviceLogin::class)->begin($this->journal->actorCalled($owner))->attemptId;
    }

    private function fakeAccount(): void
    {
        $recording = file_get_contents(dirname(__DIR__).'/Fixtures/Github/user.json');
        Http::fake(['api.github.com/*' => Http::response($recording, 200, ['Content-Type' => 'application/json'])]);
    }
}
