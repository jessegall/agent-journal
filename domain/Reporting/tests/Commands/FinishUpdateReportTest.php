<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use Carbon\CarbonImmutable;
use Domain\Reporting\Commands\FinishUpdateReport\FinishUpdateReportCommand;
use Domain\Reporting\Enums\ReporterRunStatus;
use Domain\Reporting\ReportingDomain;
use Domain\Reporting\Tests\Fixtures\ReporterFixtureBuilder;
use Domain\Reporting\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * The report a running reporter filed ends its run; a report another agent filed leaves every run running.
 */
#[TestsCommand(FinishUpdateReportCommand::class)]
final class FinishUpdateReportTest extends TestCase
{
    use RefreshHookDatabase;

    private ReporterFixtureBuilder $runs;

    protected function setUp(): void
    {
        parent::setUp();

        $until = CarbonImmutable::parse('2026-12-05 12:00');
        $this->journal->owner()->createAgent('Reporter', 'reporter');
        $this->journal->createAgent('Coder');
        $this->runs = $this->journal->fixtures(ReporterFixtureBuilder::class)->run('Reporter', $until->subHours(4), $until);
    }

    public function test_the_report_its_reporter_filed_ends_its_run(): void
    {
        $reportId = strtolower((string) Str::ulid());

        $this->finish($reportId, 'Reporter');

        $run = $this->runs->runOf('Reporter');
        $this->assertSame(ReporterRunStatus::Filed, $run->status);
        $this->assertSame($reportId, $run->report_id);
    }

    public function test_another_agents_report_leaves_the_run_running(): void
    {
        $this->finish(strtolower((string) Str::ulid()), 'Coder');

        $this->assertSame(ReporterRunStatus::Running, $this->runs->runOf('Reporter')->status);
    }

    private function finish(string $reportId, string $author): void
    {
        $this->journal->runAtTrustedEntry(
            CommandEntry::Application,
            ReportingDomain::JOURNAL_ENTRY,
            new FinishUpdateReportCommand($reportId, $this->journal->actorCalled($author)),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
