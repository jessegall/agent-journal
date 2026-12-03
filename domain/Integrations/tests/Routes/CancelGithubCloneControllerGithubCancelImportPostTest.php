<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Routes;

use Domain\Integrations\Commands\CancelGithubClone\CancelGithubCloneCommand;
use Domain\Integrations\IntegrationsDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'integrations.github-cancel-import')]
final class CancelGithubCloneControllerGithubCancelImportPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(IntegrationsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $id = '01m8xmc94dngz5f91jwfys3r3n';

        return RouteCall::as(Caller::User)
            ->parameters(['import' => $id])
            ->expects(CancelGithubCloneCommand::class, ['importId' => $id])
            ->hiddenFrom('Member');
    }
}
