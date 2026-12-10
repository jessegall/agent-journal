<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Accounts;

use App\Accounts\Commands\SetStartDefaults\SetStartDefaultsCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner sets the model and effort an account's agents start at, and whether it starts its driver's agents.
 */
#[TestsRoute('POST', 'accounts.start-defaults')]
final class SetStartDefaultsControllerStartDefaultsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $account = $journal->owner()->user('Member')->createAccount('Work');

        return RouteCall::recorded('account-start-defaults', ['01JPAGEREQUESTACCOUNT00000' => $account->id])
            ->expects(SetStartDefaultsCommand::class, [
                'accountId' => $account->id,
                'isDefault' => true,
                'model' => null,
                'effort' => null,
            ])
            ->hiddenFrom('Member');
    }
}
