<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Routes;

use App\Http\Middleware\Web\SelectProject;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Documents\DocumentsDomain;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjectFactory;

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
