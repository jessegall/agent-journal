<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Gauges\SecondJournalGauge;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(SecondJournalGauge::class)]
final class SecondJournalGaugeTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_another_journal_that_runs_on_the_machine_is_over_the_limit(): void
    {
        $this->writeServices(['app' => ['2.00%', '512MiB']]);
        $this->writeReport('second-journals', "journal-copy\t/projects/journal-copy\t2 hours ago\n");

        $reading = $this->reading();

        $this->assertTrue($reading->isOverLimit());
        $this->assertSame('journal-copy', $reading->causes[0]->value);
        $this->assertSame(['/projects/journal-copy', '2 hours ago'], array_column($reading->causes[0]->facts, 'value'));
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
