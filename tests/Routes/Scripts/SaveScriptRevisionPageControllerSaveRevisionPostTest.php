<?php

declare(strict_types=1);

namespace Tests\Routes\Scripts;

use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.save-revision')]
final class SaveScriptRevisionPageControllerSaveRevisionPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->payload(['workingVersion' => 1, 'savedRevision' => 0])
            ->expects(SaveScriptRevisionCommand::class)
            ->reply(SaveScriptRevisionCommand::class, 2)
            ->hiddenFrom('Member');
    }
}
