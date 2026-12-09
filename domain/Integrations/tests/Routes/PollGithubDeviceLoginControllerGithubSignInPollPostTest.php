<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use App\Support\Data\RecordIdentity;
use App\Support\Files\Enums\RootFolder;
use Carbon\CarbonImmutable;
use Domain\Integrations\Commands\ConnectGithubAccount\ConnectGithubAccountCommand;
use Domain\Integrations\Http\Support\GithubDeviceLogin;
use Domain\Integrations\IntegrationsDomain;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\GithubRepositoryClient;
use Illuminate\Support\Facades\Http;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\Seeding\TestJournal;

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
        $this->beginLogin();
        Http::fake([self::TOKEN_ENDPOINT => Http::sequence()
            ->push(['error' => 'slow_down', 'interval' => 10])
            ->push(['access_token' => self::TOKEN])]);
        $this->fakeAccount();
        $this->actingAs($this->journal->ownerUser());
        $address = route('integrations.github-sign-in-poll');

        $this->postJson($address)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 5]);
        $this->journal->moveServerClockTo($this->started->addSeconds(5));
        $this->postJson($address)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 10]);
        $this->postJson($address)->assertOk()->assertJson(['isConnected' => false, 'waitSeconds' => 10]);
        $this->journal->moveServerClockTo($this->started->addSeconds(15));
        $this->postJson($address)->assertOk()->assertJson(['isConnected' => true, 'waitSeconds' => 0]);

        $account = $this->app->make(GithubRepositoryClient::class)->connectedAccountOf($this->journal->actorCalled('Owner'));
        $this->assertSame('octo-owner', $account->login);
        $this->assertDatabaseMissing('integration_accounts', ['credential_ref' => self::TOKEN]);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $this->beginLogin();
        $journal->moveServerClockTo($this->started->addSeconds(5));
        Http::fake([self::TOKEN_ENDPOINT => Http::response(['access_token' => self::TOKEN])]);
        $this->fakeAccount();

        return RouteCall::as(Caller::User)
            ->expects(ConnectGithubAccountCommand::class)
            ->reply(ConnectGithubAccountCommand::class, RecordIdentity::read(new IntegrationAccount()->getMorphClass(), '01m8xmc94dngz5f91jwfys3r3n'))
            ->hiddenFrom('Member');
    }

    private function beginLogin(): void
    {
        config(['services.github.client_id' => 'recorded-client']);
        Http::fake(['github.com/login/device/code' => Http::response([
            'device_code' => 'recorded-device-secret',
            'user_code' => 'WDJB-MJHT',
            'expires_in' => 900,
            'interval' => 5,
        ])]);
        $this->app->make(GithubDeviceLogin::class)->begin();
    }

    private function fakeAccount(): void
    {
        $recording = file_get_contents(dirname(__DIR__).'/Fixtures/Github/user.json');
        Http::fake(['api.github.com/*' => Http::response($recording, 200, ['Content-Type' => 'application/json'])]);
    }
}
