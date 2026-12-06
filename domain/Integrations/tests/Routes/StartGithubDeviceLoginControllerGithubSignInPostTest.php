<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\IntegrationsDomain;
use Illuminate\Support\Facades\Http;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-sign-in')]
final class StartGithubDeviceLoginControllerGithubSignInPostTest extends GuardedRouteEntryTestCase
{
    public function test_the_device_secret_stays_out_of_the_response(): void
    {
        $this->arrange($this->journal);

        $this->actingAs($this->journal->ownerUser())->postJson(route('integrations.github-sign-in'))
            ->assertOk()
            ->assertExactJson([
                'userCode' => 'WDJB-MJHT',
                'verificationAddress' => 'https://github.com/login/device',
                'waitSeconds' => 5,
            ]);
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        config(['services.github.client_id' => 'recorded-client']);
        Http::fake(['github.com/login/device/code' => Http::response([
            'device_code' => 'recorded-device-secret',
            'user_code' => 'WDJB-MJHT',
            'verification_uri' => 'https://github.com/login/device',
            'expires_in' => 900,
            'interval' => 5,
        ])]);

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }
}
