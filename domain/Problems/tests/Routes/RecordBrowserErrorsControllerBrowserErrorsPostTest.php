<?php

declare(strict_types=1);

namespace Domain\Problems\Tests\Routes;

use Domain\Problems\Commands\RecordBrowserErrors\RecordBrowserErrorsCommand;
use Domain\Problems\ProblemsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner's browser reports its errors and they reach RecordBrowserErrors; anyone else is refused before the route.
 */
#[TestsRoute('POST', 'problems.browser-errors')]
final class RecordBrowserErrorsControllerBrowserErrorsPostTest extends GuardedRouteEntryTestCase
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
            ->payload(['errors' => [['message' => 'TypeError: x is undefined', 'source' => 'resources/js/app.ts:12']]])
            ->expects(RecordBrowserErrorsCommand::class)
            ->hiddenFrom('Member');
    }
}
