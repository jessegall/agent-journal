<?php

declare(strict_types=1);

namespace Domain\Reporting\Tests\Fixtures;

use Carbon\CarbonImmutable;
use Domain\Reporting\Enums\ReporterRunStatus;
use Domain\Reporting\Tests\TestCase;
use Illuminate\Support\Str;
use Tests\Support\RefreshHookDatabase;

/**
 * A run arranged through the journal is read back by its agent's name, running over the window it was given, and
 * holds the report it filed.
 */
final class ReporterFixturesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_arranged_run_is_read_back_running_over_its_window(): void
    {
        $from = CarbonImmutable::parse('2026-12-05 08:00');
        $until = CarbonImmutable::parse('2026-12-05 12:00');
        $this->journal->owner()->createAgent('Reporter', 'reporter');

        $run = $this->journal->fixtures(ReporterFixtureBuilder::class)->run('Reporter', $from, $until)->runOf('Reporter');

        $this->assertSame(ReporterRunStatus::Running, $run->status);
        $this->assertTrue($run->window_from->equalTo($from));
        $this->assertTrue($run->window_until->equalTo($until));
    }

    public function test_a_filed_run_holds_its_report(): void
    {
        $until = CarbonImmutable::parse('2026-12-05 12:00');
        $reportId = strtolower((string) Str::ulid());
        $this->journal->owner()->createAgent('Reporter', 'reporter');

        $run = $this->journal->fixtures(ReporterFixtureBuilder::class)
            ->run('Reporter', $until->subHours(4), $until)
            ->filed('Reporter', $reportId)
            ->runOf('Reporter');

        $this->assertSame(ReporterRunStatus::Filed, $run->status);
        $this->assertSame($reportId, $run->report_id);
    }

}
