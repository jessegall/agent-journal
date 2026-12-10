<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\StartSignIn\StartSignInCommand;
use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner starts a sign-in of a new account by a driver's method; an unknown driver or a method it lacks is refused.
 */
#[TestsRoute('POST', 'accounts.start-sign-in')]
final class StartSignInControllerStartSignInPostTest extends GuardedRouteEntryTestCase
{
    public function test_an_unknown_or_terminal_driver_or_a_method_its_driver_lacks_is_refused_and_nothing_is_sent(): void
    {
        $this->journal->owner()->recordCommands();
        $refused = [['gemini', 'oauth', 'driver'], ['terminal-claude', 'oauth', 'driver'], ['codex', 'provider_token', 'method'], ['codex', 'password', 'method']];

        foreach ($refused as [$driver, $method, $field]) {
            $this->journal->post('accounts.start-sign-in', payload: ['driver' => $driver, 'method' => $method])
                ->assertSessionHasErrors($field);
        }

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::recorded('account-sign-in', [])
            ->reply(StartSignInCommand::class, new RecordIdentity('core.accounts.sign-in-attempt', strtolower((string) Str::ulid())))
            ->expects(StartSignInCommand::class, [
                'driver' => DriverKey::fromString('claude'),
                'method' => SignInMethod::OAuth,
            ])
            ->hiddenFrom('Member');
    }
}
