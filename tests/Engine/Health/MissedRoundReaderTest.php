<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\HealthStateReader;
use App\Engine\Health\Support\MissedRoundReader;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;
use Tests\Support\WritesMachineFiles;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(MissedRoundReader::class)]
final class MissedRoundReaderTest extends EngineTestCase
{
    use RecordsHealth;
    use WritesMachineFiles;
    use WritesUpdaterReports;

    public function test_an_old_round_is_an_alert_that_goes_with_the_next_round(): void
    {
        $this->showAlert(HealthMeasure::Queue);

        $last = now()->toIso8601String();

        $this->travel(6)->minutes();

        [$stopped] = $this->states();

        $this->assertSame(HealthMeasure::Rounds, $stopped->measure());
        $this->assertTrue($stopped->leadsAs(HealthStatus::Over));
        $this->assertSame($last, $stopped->since()->get());
        $this->assertSame(360, (int) $stopped->point->value);

        $this->measure(HealthMeasure::Queue, 10);

        $this->assertSame([HealthMeasure::Queue], $this->measuresShown());
    }

    public function test_a_fresh_round_is_none(): void
    {
        $this->writeJournalStart(minutesAgo: 60);

        $this->measure(HealthMeasure::Queue, 10);

        $this->travel(4)->minutes();

        $this->assertSame([], $this->measuresShown());
    }

    public function test_a_journal_that_just_started_has_time_for_its_first_round(): void
    {
        $this->measure(HealthMeasure::Queue, 10);

        $this->travel(8)->hours();

        $this->writeJournalStart(minutesAgo: 4);

        $this->assertSame([], $this->measuresShown());
    }

    public function test_a_journal_that_runs_for_long_without_a_round_is_an_alert_since_its_start(): void
    {
        $this->writeJournalStart(minutesAgo: 6);

        [$stopped] = $this->states();

        $this->assertSame(HealthMeasure::Rounds, $stopped->measure());
        $this->assertSame(now()->subMinutes(6)->toIso8601String(), $stopped->since()->get());
    }

    public function test_a_checkout_names_the_command_that_starts_the_service(): void
    {
        config([
            'app.env' => 'local',
            'journal.developer.source_folder' => '/srv/code/journal',
        ]);

        $this->writeJournalStart(minutesAgo: 6);

        $cause = $this->states()[0]->cause()->get();

        $this->assertSame(__('core.engine.health.cause.service_off', ['service' => 'background']), $cause->name);
        $this->assertSame(['docker compose up -d', '/srv/code/journal'], array_column($cause->facts, 'value'));
    }

    public function test_an_installation_is_repaired_by_an_update(): void
    {
        $this->writeJournalStart(minutesAgo: 6);
        $this->writeServices(['app' => ['2.00%', '512MiB']]);

        $cause = $this->states()[0]->cause()->get();

        $this->assertSame(__('core.engine.health.cause.service_off', ['service' => 'background']), $cause->name);
        $this->assertSame(['Update now'], array_column($cause->facts, 'value'));
        $this->assertSame(route('settings'), $cause->href->get());
    }

    public function test_a_service_that_runs_without_a_round_is_stuck(): void
    {
        $this->writeJournalStart(minutesAgo: 6);
        $this->writeServices(['background' => ['2.00%', '512MiB']]);

        $name = __('core.engine.health.cause.service_stuck', ['service' => 'background']);

        $this->assertSame($name, $this->states()[0]->cause()->get()->name);
    }

    public function test_a_journal_that_measures_reads_the_points_once(): void
    {
        $this->measure(HealthMeasure::Queue, 10);

        DB::enableQueryLog();

        $this->states();

        $this->assertCount(2, DB::getQueryLog());
    }

    /**
     * How the measures stand now.
     *
     * @return list<MeasureState>
     */
    private function states(): array
    {
        return $this->app->make(HealthStateReader::class)->read();
    }

    /**
     * What is measured of each state.
     *
     * @return list<HealthMeasure>
     */
    private function measuresShown(): array
    {
        return array_map(static fn (MeasureState $state): HealthMeasure => $state->measure(), $this->states());
    }
}
