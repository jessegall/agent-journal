<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Deprecated\Accounts\Commands\RemoveAccount\RemoveAccountCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner removes an account.
 */
#[TestsRoute('DELETE', 'accounts.remove')]
final class RemoveAccountControllerRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $accountId = strtolower((string) Str::ulid());

        return RouteCall::recorded('account-remove', [
            '01JPAGEREQUESTACCOUNT00000' => $accountId,
        ])
            ->expects(RemoveAccountCommand::class, [
                'accountId' => $accountId,
            ])
            ->hiddenFrom('Member');
    }
}
