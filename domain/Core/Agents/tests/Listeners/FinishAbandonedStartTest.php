<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Listeners;

use App\Engine\Drivers\Enums\StartStep;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\TurnLock;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Listeners\FinishAbandonedStart;
use Domain\Core\Agents\Tests\Support\SeedsStarts;
use Illuminate\Support\Facades\DB;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FinishAbandonedStart::class)]
final class FinishAbandonedStartTest extends EngineTestCase
{
    use SeedsStarts;

    public function test_a_start_ends_with_a_turn_that_no_worker_runs_any_more(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->app->make(FinishAbandonedStart::class)->handle(new DriverRunEnded('run', $agent->actorId(), 'inbox:x'));

        $this->assertSame(AgentStartStatus::Abandoned, $this->startOf($agent)->status);
    }

    public function test_a_start_goes_on_while_another_run_of_the_agent_took_it_over(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());

        $this->workInRun($agent, $this->startOf($agent)->inbox_id);

        $this->app->make(FinishAbandonedStart::class)->handle(new DriverRunEnded('run', $agent->actorId(), 'inbox:x'));

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);
    }

    public function test_a_worker_that_still_runs_the_turn_says_itself_how_its_start_went(): void
    {
        $agent = $this->agentStartingAt(StartStep::MakeContainer, $this->actor());
        $worker = new TurnLock(DB::connectUsing('worker', config()->array('database.connections.pgsql')));

        $this->assertTrue($worker->hasTaken($agent->actorId()));

        $this->app->make(FinishAbandonedStart::class)->handle(new DriverRunEnded('run', $agent->actorId(), 'inbox:x'));

        $worker->release($agent->actorId());

        $this->assertSame(AgentStartStatus::Running, $this->startOf($agent)->status);
    }
}
