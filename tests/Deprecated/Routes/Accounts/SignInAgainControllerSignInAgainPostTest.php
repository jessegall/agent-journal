<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\SignInAgain\SignInAgainCommand;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner signs a saved account in again.
 */
#[TestsRoute('POST', 'accounts.sign-in-again')]
final class SignInAgainControllerSignInAgainPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $account = $journal->owner()->user('Member')->createAccount('Work');

        return RouteCall::recorded('account-sign-in-again', ['01JPAGEREQUESTACCOUNT00000' => $account->id])
            ->reply(SignInAgainCommand::class, new RecordIdentity('core.accounts.sign-in-attempt', strtolower((string) Str::ulid())))
            ->expects(SignInAgainCommand::class, ['accountId' => $account->id])
            ->hiddenFrom('Member');
    }
}
