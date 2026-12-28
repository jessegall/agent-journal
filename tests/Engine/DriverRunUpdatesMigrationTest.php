<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Drivers\Claude\StreamJsonDriver;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('database/migrations/2027_02_13_101670_index_the_latest_update_of_an_agents_runs.php')]
final class DriverRunUpdatesMigrationTest extends EngineTestCase
{
    public function test_a_fresh_install_can_take_an_agents_latest_run_update_from_the_index(): void
    {
        $actorId = $this->actor()->actorId();
        $standings = Agent::query()->forStandings()->where('agents.actor_id', $actorId);

        DB::statement('set local enable_seqscan = off');

        $plan = $standings->explain()->pluck('QUERY PLAN')->implode("\n");

        $this->assertStringContainsString('driver_runs_actor_id_updated_at_index', $plan);
        $this->assertStringContainsString('Limit', $plan);
    }

    public function test_an_upgrade_keeps_the_latest_run_update(): void
    {
        $path = database_path('migrations/2027_02_13_101670_index_the_latest_update_of_an_agents_runs.php');
        $migration = require $path;
        $migration->down();

        $this->freezeSecond();
        $actorId = $this->actor()->actorId();
        $firstToken = DriverRun::hashOf('first run');
        $nextToken = DriverRun::hashOf('next run');
        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', $firstToken, StreamJsonDriver::class));
        $this->travel(1)->seconds();
        $this->dispatch(new CreateDriverRunCommand($actorId, 'inbox:chat', $nextToken, StreamJsonDriver::class));
        $updates = DriverRun::query()->where('actor_id', $actorId);
        $latest = $updates->max('updated_at');

        $migration->up();

        $this->assertTrue(Schema::hasIndex('driver_runs', ['actor_id', 'updated_at']));
        $this->assertSame(2, $updates->count());
        $this->assertSame($latest, $updates->max('updated_at'));
    }
}
