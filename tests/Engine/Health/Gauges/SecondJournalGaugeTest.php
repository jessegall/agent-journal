<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\SecondJournalGauge;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(SecondJournalGauge::class)]
final class SecondJournalGaugeTest extends EngineTestCase
{
    use WritesUpdaterReports;

    #[TestWith(['/Users/ada/journal-copy', '3 weeks ago'])]
    #[TestWith(['/Users/ada/.local/share/journal/worktrees/journal-copy', '47 hours ago'])]
    #[TestWith(['/Users/ada/.local/share/journal/tmp/1a2b3c/journal', 'About an hour ago'])]
    public function test_another_journal_that_runs_on_the_machine_is_named_and_is_no_fault(string $folder, string $age): void
    {
        $this->writeServices(['app' => ['2.00%', '512MiB']]);
        $this->writeReport('second-journals', "journal-copy\t{$folder}\t{$age}\n");

        $reading = $this->reading();

        $this->assertFalse($reading->isOverLimit());
        $this->assertSame('journal-copy', $reading->causes[0]->value);
        $this->assertSame([$folder, $age], array_column($reading->causes[0]->facts, 'value'));
    }

    #[TestWith(['/Users/ada/.local/share/journal/worktrees/journal-copy', '2 days ago'])]
    #[TestWith(['/Users/ada/.local/share/journal/tmp/1a2b3c/journal', '3 weeks ago'])]
    public function test_only_one_an_agent_left_running_is_over_the_limit(string $folder, string $age): void
    {
        $this->writeServices(['app' => ['2.00%', '512MiB']]);
        $this->writeReport(
            'second-journals',
            "journal-own\t/Users/ada/journal\t3 months ago\njournal-copy\t{$folder}\t{$age}\n",
        );

        $reading = $this->reading();

        $this->assertSame(1.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertCount(2, $reading->causes);
    }

    public function test_a_journal_alone_is_fine(): void
    {
        $this->writeServices(['app' => ['2.00%', '512MiB']]);

        $this->assertFalse($this->reading()->isOverLimit());
    }

    public function test_nothing_is_read_where_no_updater_reports(): void
    {
        $this->assertTrue($this->app->make(SecondJournalGauge::class)->read()->isEmpty());
    }

    /**
     * What the gauge reads now.
     */
    private function reading(): HealthReading
    {
        return $this->app->make(SecondJournalGauge::class)->read()->get();
    }
}
