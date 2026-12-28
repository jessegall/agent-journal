<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Commands;

use Carbon\CarbonImmutable;
use Domain\Plugins\Commands\StartWholeRun\StartWholeRunCommand;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Jobs\WholeRunStarter;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Tests\Support\RunsPluginChecks;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(StartWholeRunCommand::class)]
final class StartWholeRunTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use RunsPluginChecks;

    public function test_the_clock_starts_one_check_of_the_whole_project_at_night(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-02-01 11:00:00'));

        $pluginId = $this->switchedOnPlugin(self::CAPTURED);

        $this->checkerReports(self::passed());

        $runs = Plugin::query()->findOrFail($pluginId)->checkRuns()->forChecks();
        $round = fn () => $this->app->call(new WholeRunStarter()->handle(...));

        $round();

        $this->assertSame(0, $runs->count());

        $this->travelTo(CarbonImmutable::parse('2027-02-02 01:00:00'));

        $round();

        $queries = $this->queriesOn('plugin_check_runs', $round);

        $this->assertCount(1, $queries);
        $run = $runs->sole();

        $this->assertTrue($run->reach->is(RunReach::Project));
        $this->assertTrue($run->trigger->is(CheckTrigger::Schedule));
        $this->assertTrue($run->state->is(CheckRunState::Passed));
    }
}
