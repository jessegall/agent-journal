<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertReturned;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\Events\HealthAlertSolved;
use App\Engine\Health\Events\HealthMeasured;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use Illuminate\Support\Facades\DB;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordsHealth;

#[TestSubject(RecordHealthCommand::class)]
final class RecordHealthTest extends EngineTestCase
{
    use RecordsHealth;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-24 01:00:00');
    }

    public function test_five_minutes_make_one_point_with_its_last_and_its_highest_value(): void
    {
        $this->measure(HealthMeasure::Queue, 40);
        $this->travel(1)->minutes();
        $this->measure(HealthMeasure::Queue, 70);
        $this->travel(1)->minutes();
        $this->measure(HealthMeasure::Queue, 20);

        $point = HealthPoint::query()->sole();

        $this->assertSame([20.0, 70.0, 100.0], [$point->value, $point->peak, $point->limit]);

        $this->travel(3)->minutes();
        $this->measure(HealthMeasure::Queue, 5);

        $this->assertSame([20.0, 5.0], HealthPoint::query()->inOrder()->pluck('value')->all());
    }

    public function test_a_round_costs_the_same_few_queries_however_many_measures_there_are(): void
    {
        $readings = array_map(
            static fn (HealthMeasure $measure): HealthReading => new HealthReading($measure, value: 10, limit: 100),
            array_slice(HealthMeasure::cases(), 0, 10),
        );

        $this->dispatch(new RecordHealthCommand($readings));

        $this->travel(10)->seconds();

        DB::enableQueryLog();

        $this->dispatch(new RecordHealthCommand($readings));

        $ofHealth = preg_grep('/"health_/', array_column(DB::getQueryLog(), 'query'));

        $this->assertCount(3, $ofHealth);
        $this->assertDatabaseCount('health_points', 10);
    }

    public function test_points_are_kept_for_six_hours(): void
    {
        $this->measure(HealthMeasure::Queue, 1);
        $this->travel(5)->hours();
        $this->measure(HealthMeasure::Queue, 2);
        $this->travel(65)->minutes();
        $this->measure(HealthMeasure::Queue, 3);

        $this->assertSame([2.0, 3.0], HealthPoint::query()->inOrder()->pluck('value')->all());
    }

    public function test_an_alert_shows_once_when_the_measure_stays_over_its_limit(): void
    {
        $this->recordEvents();

        $this->measure(HealthMeasure::Queue, 120);
        $this->travel(10)->seconds();
        $this->measure(HealthMeasure::Queue, 130);

        $this->assertNotRaised(HealthAlertShown::class);

        $this->travel(10)->seconds();
        $this->measure(HealthMeasure::Queue, 140);
        $this->travel(10)->seconds();
        $this->measure(HealthMeasure::Queue, 150);

        $this->assertRaisedTimes(HealthAlertShown::class, 1);
        $this->assertSame('2026-12-24T01:00:00+00:00', HealthAlert::query()->sole()->started_at->toIso8601String());
    }

    public function test_a_short_peak_leaves_no_alert(): void
    {
        $this->recordEvents();

        $this->measure(HealthMeasure::Queue, 120);
        $this->travel(10)->seconds();
        $this->measure(HealthMeasure::Queue, 90);

        $this->assertDatabaseCount('health_alerts', 0);
        $this->assertNotRaised(HealthAlertSolved::class);
    }

    public function test_an_alert_ends_below_the_limit_and_the_same_one_returns_within_a_minute(): void
    {
        $alert = $this->showAlert(HealthMeasure::Queue);

        $this->recordEvents();
        $this->measure(HealthMeasure::Queue, 80);

        $this->assertRaisedTimes(HealthAlertSolved::class, 1);
        $this->assertTrue($alert->refresh()->ended_at->isDefined());

        $this->travel(30)->seconds();
        $this->measure(HealthMeasure::Queue, 120);

        $this->assertRaisedTimes(HealthAlertReturned::class, 1);
        $this->assertTrue($alert->refresh()->ended_at->isEmpty());
        $this->assertDatabaseCount('health_alerts', 1);
    }

    public function test_an_alert_long_after_it_ended_is_another_one(): void
    {
        $this->showAlert(HealthMeasure::Queue);
        $this->measure(HealthMeasure::Queue, 80);
        $this->travel(5)->minutes();
        $this->showAlert(HealthMeasure::Queue);

        $this->assertDatabaseCount('health_alerts', 2);
    }

    public function test_a_solved_alert_is_forgotten_after_a_week(): void
    {
        $this->showAlert(HealthMeasure::Queue);
        $this->measure(HealthMeasure::Queue, 80);
        $this->travel(8)->days();
        $this->measure(HealthMeasure::Queue, 80);

        $this->assertDatabaseCount('health_alerts', 0);
    }

    public function test_open_pages_are_told_once_a_minute(): void
    {
        $this->recordEvents();

        $this->measure(HealthMeasure::Queue, 1);
        $this->travel(10)->seconds();
        $this->measure(HealthMeasure::Queue, 2);

        $this->assertRaisedTimes(HealthMeasured::class, 1);

        $this->travel(50)->seconds();
        $this->measure(HealthMeasure::Queue, 3);

        $this->assertRaisedTimes(HealthMeasured::class, 2);
    }
}
