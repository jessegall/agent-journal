<?php

declare(strict_types=1);

namespace Tests\Routes\Scripts;

use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.edit-draft')]
final class EditDraftPageControllerEditDraftPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->payload(['version' => 0, 'start' => 0, 'before' => '', 'after' => 'example'])
            ->expects(EditScriptDraftCommand::class)
            ->hiddenFrom('Member');
    }
}
