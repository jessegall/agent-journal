<?php

declare(strict_types=1);

namespace Tests\Engine\Health\Gauges;

use App\Engine\Health\Gauges\BlockedGauge;
use Illuminate\Database\ConnectionInterface;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BlockedGauge::class)]
final class BlockedGaugeTest extends EngineTestCase
{
    public function test_it_reads_who_holds_a_lock_by_its_table_and_step_and_shows_no_values(): void
    {
        $this->mock(ConnectionInterface::class)->shouldReceive('select')->andReturn([(object) [
            'query' => 'update "tasks" set "title" = \'private words\' where "id" = 1',
            'seconds_waited' => '14.2',
            'seconds_held' => '20',
            'waiting_count' => 3,
        ]]);

        $reading = $this->app->make(BlockedGauge::class)->read()->get();

        $this->assertSame(14.2, $reading->value);
        $this->assertTrue($reading->isOverLimit());
        $this->assertSame('tasks', $reading->causes[0]->name);
        $this->assertSame(['Update', '20 s', '3'], array_column($reading->causes[0]->facts, 'value'));
        $this->assertStringNotContainsString('private', json_encode($reading, JSON_THROW_ON_ERROR));
    }

    public function test_a_database_nobody_waits_in_is_fine(): void
    {
        $this->assertSame(0.0, $this->app->make(BlockedGauge::class)->read()->get()->value);
    }
}
