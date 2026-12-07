<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Bus\Enums\CommandEntry;
use App\Http\Handover\OneTimeCode;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use App\Projects\Enums\FolderReportStatus;
use App\Projects\Models\ProjectExportAttempt;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'connections.projects.folder-report-status')]
final class FolderReportStatusControllerProjectsFolderReportStatusGetTest extends RouteEntryTestCase
{
    private const string ROUTE = 'connections.projects.folder-report-status';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $journal->owner()->asOwner(new IssueProjectExportAttemptCommand($digest, null));
        $report = new RecordProjectExportPathCommand($digest, '/home/lee/shop', null, null);
        $journal->runAtTrustedEntry(CommandEntry::FolderReport, 'folder report', $report);

        return RouteCall::as(Caller::Public)->headers(['Authorization' => "Bearer {$code}"]);
    }

    public function test_a_report_can_read_its_status_without_disclosing_its_folder(): void
    {
        $call = $this->arrange($this->journal);
        $response = $this->send($call, Caller::Public)->assertOk();

        $this->assertSame(FolderReportStatus::Waiting->value."\n", $response->getContent());
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
    }

    public function test_a_code_cannot_track_an_unreported_attempt(): void
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand($digest, null));

        $this->get(route(self::ROUTE), ['Authorization' => "Bearer {$code}"])->assertNotFound();
        $this->get(route(self::ROUTE))->assertNotFound();
    }

    public function test_a_report_that_waited_too_long_is_expired(): void
    {
        $call = $this->arrange($this->journal);
        $this->journal->travelTo(CarbonImmutable::now()->addMinutes(ProjectExportAttempt::MINUTE_LIMIT + 1));

        $response = $this->send($call, Caller::Public)->assertOk();

        $this->assertSame(FolderReportStatus::Expired->value."\n", $response->getContent());
    }
}
