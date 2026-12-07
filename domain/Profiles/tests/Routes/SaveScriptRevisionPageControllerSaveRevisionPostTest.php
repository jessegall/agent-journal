<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\SaveScriptRevision\SaveScriptRevisionCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.save-revision')]
final class SaveScriptRevisionPageControllerSaveRevisionPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
    }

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
