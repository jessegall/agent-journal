<?php

declare(strict_types=1);

namespace Tests\Engine\Health;

use App\Engine\Domains\SharedServices;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\HealthMeter;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use Illuminate\Contracts\Queue\Factory;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesMachineFiles;

#[TestSubject(HealthMeter::class)]
final class HealthMeterTest extends EngineTestCase
{
    use WritesMachineFiles;

    public function test_it_measures_every_ten_seconds(): void
    {
        Process::fake();

        $this->writeMachine(16, 4);

        $meter = $this->app->make(HealthMeter::class);

        $meter->run();

        $this->assertSame(12.0 * 1024 ** 3, $this->valueOf(HealthMeasure::Memory));

        config(['journal.machine_folder' => '/nowhere']);

        $this->travel(5)->seconds();
        $this->assertSame(0, $this->queriesOf($meter->run(...)));

        $this->travel(5)->seconds();
        $this->assertGreaterThan(0, $this->queriesOf($meter->run(...)));
    }

    public function test_it_shows_an_alert_in_a_later_round_of_the_same_program(): void
    {
        Exceptions::fake();
        Process::fake();

        $this->writeMachine(16, 0.1);

        $meter = $this->app->make(HealthMeter::class);

        foreach (range(1, 4) as $round) {
            $this->app->make(SharedServices::class)->forget();

            $meter->run();

            $this->travel(10)->seconds();
        }

        Exceptions::assertNothingReported();
        $this->assertTrue(HealthAlert::query()->firstOrFail()->shown_at->isDefined());
    }

    public function test_a_gauge_that_fails_leaves_the_others_alone(): void
    {
        Exceptions::fake();
        Process::fake();

        // Tests run every queue at once, and only the queues workers take from are measured.
        config(['queue.connections.redis.driver' => 'redis']);

        $this->mock(Factory::class)->shouldReceive('connection')->andThrow(new RuntimeException('No answer'));

        $this->app->make(HealthMeter::class)->run();

        Exceptions::assertReported(RuntimeException::class);
        $this->assertFalse(HealthPoint::query()->forMeasure(HealthMeasure::Queue)->exists());
        $this->assertTrue(HealthPoint::query()->forMeasure(HealthMeasure::Blocked)->exists());
    }

    /**
     * The newest value of the measure.
     */
    private function valueOf(HealthMeasure $measure): float
    {
        return HealthPoint::query()->forMeasure($measure)->newestFirst()->firstOrFail()->value;
    }

    /**
     * How many queries the work makes.
     *
     * @param  callable(): void  $work
     * @return int
     */
    private function queriesOf(callable $work): int
    {
        $connection = $this->app->make('db')->connection();

        $connection->enableQueryLog();

        $connection->flushQueryLog();

        $work();

        return count($connection->getQueryLog());
    }
}
