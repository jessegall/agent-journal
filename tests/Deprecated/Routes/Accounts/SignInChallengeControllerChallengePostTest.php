<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner reads a running sign-in's challenge, which no cache keeps.
 */
#[TestsRoute('POST', 'accounts.challenge')]
final class SignInChallengeControllerChallengePostTest extends GuardedRouteEntryTestCase
{
    public function test_a_sign_in_shows_no_challenge_until_its_login_prints_one_and_no_cache_keeps_it(): void
    {
        $this->journal->owner();
        $attemptId = $this->journal->asOwner(new StartSignInCommand(DriverKey::fromString('claude'), SignInMethod::ProviderToken))->get()->id;

        $read = $this->journal->post('accounts.challenge', ['attempt' => $attemptId])->assertOk();

        $this->assertSame(['address' => null, 'code' => null], $read->json());
        $this->assertStringContainsString('no-store', (string) $read->headers->get('Cache-Control'));
    }

    public function test_a_guest_gets_a_json_denial_no_cache_keeps(): void
    {
        $response = $this->post(route('accounts.challenge', ['attempt' => strtolower((string) Str::ulid())]));

        $response->assertUnauthorized()->assertJsonStructure(['message']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['attempt' => strtolower((string) Str::ulid())])
            ->hiddenFrom('Member');
    }
}
