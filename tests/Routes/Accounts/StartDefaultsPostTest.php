<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner makes one of their accounts the one new chats start on, as the Accounts page sends it.
 */
#[TestsRoute('POST', 'accounts.start-defaults')]
final class StartDefaultsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $accountId = strtolower((string) Str::ulid());

        return RouteCall::recorded('account-start-defaults', [
            '01JPAGEREQUESTACCOUNT00000' => $accountId,
        ])
            ->expects(SetStartDefaultsCommand::class, [
                'accountId' => $accountId,
                'isDefault' => true,
                'model' => null,
                'effort' => null,
            ])
            ->hiddenFrom('Member');
    }
}
