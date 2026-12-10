<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use Domain\Documents\Commands\CloseReport\CloseReportCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\DocumentsDomain;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner closes a report with a reason.
 */
#[TestsRoute('POST', 'documents.settle-report')]
final class SettleReportPageControllerSettleReportPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        $report = $journal->run(
            new CreateReportCommand(
                title: 'Trace',
                abstract: 'The cause.',
                body: "# Trace\nFound it.",
                projectId: TestProjectFactory::local()->id,
            ),
        )->get();

        return RouteCall::as(Caller::User)
            ->parameters(['report' => $report->number])
            ->payload(['reason' => 'Fixed and checked.', 'revision' => 1])
            ->expects(CloseReportCommand::class, [
                'reportReference' => (string) $report->number,
                'reason' => 'Fixed and checked.',
            ]);
    }
}
