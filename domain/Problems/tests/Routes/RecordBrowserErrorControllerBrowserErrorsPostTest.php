<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Routes;

use Domain\Problems\Commands\RecordBrowserError\RecordBrowserErrorCommand;
use Domain\Problems\ProblemsDomain;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner's browser reports an error and it reaches RecordBrowserError; anyone else is refused before the route.
 */
#[TestsRoute('POST', 'problems.browser-errors')]
final class RecordBrowserErrorControllerBrowserErrorsPostTest extends GuardedRouteEntryTestCase
{
    /**
     * The domain this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(ProblemsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['message' => 'TypeError: x is undefined', 'source' => 'resources/js/app.ts:12'])
            ->expects(RecordBrowserErrorCommand::class)
            ->hiddenFrom('Member');
    }
}
