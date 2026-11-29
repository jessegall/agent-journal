<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner sets what new chats start with on one of their accounts: whether it is the default, its model and effort.
 */
#[TestsRoute('POST', 'accounts.start-defaults')]
final class StartDefaultsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $accountId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters(['account' => $accountId])
            ->payload(['isDefault' => true, 'model' => 'sonnet', 'effort' => 'high'])
            ->expects(SetStartDefaultsCommand::class, [
                'accountId' => $accountId,
                'isDefault' => true,
                'model' => 'sonnet',
                'effort' => 'high',
            ])
            ->hiddenFrom('Member');
    }
}
