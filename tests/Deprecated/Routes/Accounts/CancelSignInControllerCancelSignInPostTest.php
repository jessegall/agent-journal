<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\CancelSignIn\CancelSignInCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner gives a running sign-in up.
 */
#[TestsRoute('POST', 'accounts.cancel-sign-in')]
final class CancelSignInControllerCancelSignInPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $attemptId = strtolower((string) Str::ulid());

        return RouteCall::recorded('account-sign-in-cancel', ['01JPAGEREQUESTATTEMPT00000' => $attemptId])
            ->expects(CancelSignInCommand::class, ['attemptId' => $attemptId])
            ->hiddenFrom('Member');
    }
}
