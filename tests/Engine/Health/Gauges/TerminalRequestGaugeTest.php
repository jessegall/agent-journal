<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\TerminalRequestGauge;
use App\Engine\Health\TerminalRequestCounter;
use App\Engine\Sessions\Contracts\DriverRunStore;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(TerminalRequestGauge::class)]
final class TerminalRequestGaugeTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_it_reads_the_terminal_that_calls_most_and_names_its_agent(): void
    {
        $this->travelTo('2026-12-24 01:00:10');

        $busy = $this->newActor();
        $quiet = $this->newActor();
        $counter = $this->app->make(TerminalRequestCounter::class);

        $this->workInRun($busy, 'x');
        $this->workInRun($quiet, 'y');

        for ($request = 0; $request < 61; $request++) {
            $counter->count($busy->actorId());
        }

        $counter->count($quiet->actorId());

        $this->travel(1)->minutes();

        $reading = $this->app->make(TerminalRequestGauge::class)->read()->get();

        $this->assertSame(61.0, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame($busy->name(), $reading->causes[0]->name);
        $this->assertSame(['61 /min', '1 /min'], array_column($reading->causes, 'value'));
    }

    public function test_busiest_terminals_share_one_actor_lookup_and_a_missing_actor_reads_as_deleted(): void
    {
        $this->travelTo('2026-12-24 01:00:10');
        $busy = $this->newActor();
        $quiet = $this->newActor();
        $missing = (string) Str::ulid();
        $actors = [$busy->actorId(), $quiet->actorId(), $missing];
        $this->mock(DriverRunStore::class)->shouldReceive('findMany')->once()->andReturn($actors);
        $counter = $this->app->make(TerminalRequestCounter::class);

        foreach ([$busy->actorId(), $busy->actorId(), $quiet->actorId(), $missing] as $actorId) {
            $counter->count($actorId);
        }

        $this->travel(1)->minutes();
        $gauge = $this->app->make(TerminalRequestGauge::class);
        $names = [$busy->name(), $quiet->name(), __('core.actors.gone')];
        $read = function () use ($gauge, $names): void {
            $reading = $gauge->read()->get();

            $this->assertSame($names, array_column($reading->causes, 'name'));
        };
        $queries = $this->queriesOn('actors', $read);

        $this->assertCount(1, $queries, implode("\n", $queries));
    }
}
