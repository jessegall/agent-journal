<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Exceptions\GithubDeviceAttemptsFull;
use Domain\Integrations\Http\Support\GithubDeviceAttemptStore;
use Domain\Integrations\IntegrationsDomain;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-sign-in')]
final class StartGithubDeviceLoginControllerGithubSignInPostTest extends GuardedRouteEntryTestCase
{
    private const string ATTEMPT_ID = '6f1c2b3a-4d5e-4f60-8a7b-9c0d1e2f3a4b';

    public function test_the_device_secret_stays_out_of_the_response(): void
    {
        $this->arrange($this->journal);
        Str::createUuidsUsing(fn () => Uuid::fromString(self::ATTEMPT_ID));

        $response = $this->actingAs($this->journal->ownerUser())->postJson(route('integrations.github-sign-in'))
            ->assertOk()
            ->assertExactJson([
                'attemptId' => self::ATTEMPT_ID,
                'userCode' => 'WDJB-MJHT',
                'verificationAddress' => 'https://github.com/login/device',
                'waitSeconds' => 5,
            ]);

        Str::createUuidsNormally();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_third_running_sign_in_is_refused_with_a_cancel_choice(): void
    {
        $this->arrange($this->journal);
        $this->actingAs($this->journal->ownerUser());
        $address = route('integrations.github-sign-in');

        $first = $this->postJson($address)->assertOk()->json('attemptId');
        $second = $this->postJson($address)->assertOk()->json('attemptId');
        $this->postJson($address)->assertConflict()
            ->assertJson(['message' => GithubDeviceAttemptsFull::over(GithubDeviceAttemptStore::ACTIVE_ATTEMPT_LIMIT)->getMessage()]);

        $this->assertNotSame($first, $second);
        $this->postJson(route('integrations.github-sign-in-cancel'), ['attemptId' => $first])->assertOk();
        $this->postJson($address)->assertOk();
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
