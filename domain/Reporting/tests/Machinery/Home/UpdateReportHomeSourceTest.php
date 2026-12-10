<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Machinery\Home;

use App\Http\Data\RecordPanelData;
use App\Processes\Enums\Tone;
use Carbon\CarbonImmutable;
use Domain\Documents\Commands\CloseReport\CloseReportCommand;
use Domain\Documents\Commands\CreateReport\CreateReportCommand;
use Domain\Documents\Data\CreatedRecord;
use Domain\Reporting\Http\Support\UpdateReportHomeSource;
use Domain\Reporting\Tests\Fixtures\ReporterFixtureBuilder;
use Domain\Reporting\Tests\TestCase;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * Home shows the owner an update report is ready while the newest filed one is still open, and links to it; a
 * closed report, or a run that filed nothing yet, shows nothing.
 */
#[TestsMachinery(UpdateReportHomeSource::class)]
final class UpdateReportHomeSourceTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['reporter_runs', 'links', 'reports', 'document_revisions', 'documents', 'number_groups'];

    private const string REPORT_TITLE = 'Update report';

    private ReporterFixtureBuilder $runs;

    protected function setUp(): void
    {
        parent::setUp();

        $until = CarbonImmutable::parse('2026-12-05 12:00');
        $this->journal->owner()->createAgent('Reporter');
        $this->runs = $this->journal->fixtures(ReporterFixtureBuilder::class)->run('Reporter', $until->subHours(4), $until);
    }

    public function test_the_newest_filed_report_needs_the_owner_and_opens_in_a_side_panel(): void
    {
        $report = $this->fileReport();

        $needs = $this->app->make(UpdateReportHomeSource::class)->needs();
        $reportNumber = (string) $report->number;
        $panel = new RecordPanelData(UpdateReportHomeSource::REPORT_RECORD_TYPE, $reportNumber, self::REPORT_TITLE);

        $this->assertCount(1, $needs);
        $this->assertSame(route('documents.report', ['report' => $report->number], false), $needs[0]->href);
        $this->assertEquals($panel, $needs[0]->panel);
        $this->assertSame(Tone::Note, $needs[0]->tone);
    }

    public function test_a_closed_report_no_longer_needs_the_owner(): void
    {
        $report = $this->fileReport();
        $this->journal->asOwner(new CloseReportCommand((string) $report->number, 'Read it.'));

        $this->assertSame([], $this->app->make(UpdateReportHomeSource::class)->needs());
    }

    public function test_a_run_still_reading_shows_nothing(): void
    {
        $this->assertSame([], $this->app->make(UpdateReportHomeSource::class)->needs());
    }

    private function fileReport(): CreatedRecord
    {
        $command = new CreateReportCommand(title: self::REPORT_TITLE, abstract: 'What changed', body: "Text\n", projectId: TestProjectFactory::local()->id);
        $report = $this->journal->asOwner($command)->get();
        $this->runs->filed('Reporter', $report->id);

        return $report;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
