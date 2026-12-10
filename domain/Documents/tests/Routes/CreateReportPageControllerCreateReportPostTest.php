<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Http\Middleware\Web\SelectProject;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner files a new report from the library.
 */
#[TestsRoute('POST', 'documents.create-report')]
final class CreateReportPageControllerCreateReportPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(DocumentsDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->headers([SelectProject::HEADER => TestProjectFactory::local()->id])
            ->payload(['title' => 'Design', 'abstract' => 'The plan.', 'body' => '# Design'])
            ->reply(CreateReportCommand::class, new CreatedRecord(
                strtolower((string) Str::ulid()),
                3,
                'documents.report',
            ))
            ->expects(CreateReportCommand::class, [
                'title' => 'Design',
                'abstract' => 'The plan.',
                'body' => '# Design',
                'relatedRecords' => [],
            ]);
    }
}
