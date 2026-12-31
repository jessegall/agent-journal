<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Drivers\Claude\TerminalDriver;
use App\Engine\Options\None;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Agents\Commands\StopAgent\StopAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StopAgentCommand::class)]
final class StopAgentTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsInbox;

    public function test_the_one_an_agent_works_for_stops_its_turn(): void
    {
        $this->actor();

        [$agent, $runId] = $this->working();

        $this->domain(AgentsApi::class)->stop($agent->id);

        $this->assertTrue(DriverRun::query()->findOrFail($runId)->is_stop_requested);
    }

    public function test_a_stop_says_whether_the_work_goes_on_and_an_ended_one_stays_ended(): void
    {
        $this->actor();

        [$agent, $runId] = $this->working();

        $this->domain(AgentsApi::class)->stop($agent->id, StoppedWork::Paused);

        $this->assertSame(StoppedWork::Paused, DriverRun::query()->findOrFail($runId)->stopped_work);

        $this->dispatch(new StopDriverRunCommand($runId));
        $this->domain(AgentsApi::class)->stop($agent->id, StoppedWork::Paused);

        $this->assertSame(StoppedWork::Ended, DriverRun::query()->findOrFail($runId)->stopped_work);
    }

    public function test_somebody_who_may_not_stop_the_agent_is_refused(): void
    {
        $this->actor();

        [$agent, $runId] = $this->working();

        $this->current()->actAs($this->newActor());

        $this->assertThrows(fn () => $this->domain(AgentsApi::class)->stop($agent->id), AgentRefused::class);
        $this->assertFalse(DriverRun::query()->findOrFail($runId)->is_stop_requested);
    }

    public function test_nobody_stops_nothing(): void
    {
        $this->actor();

        [$agent, $runId] = $this->working();

        $this->assertThrows(
            fn () => $this->current()->withoutActor(fn () => $this->domain(AgentsApi::class)->stop($agent->id)),
        );

        $this->assertFalse(DriverRun::query()->findOrFail($runId)->is_stop_requested);
    }

    /**
     * An agent of the signed-in user that works on a turn, with its run.
     *
     * @return array{AgentResource, string}
     */
    private function working(): array
    {
        $agent = Agent::query()->where('actor_id', $this->agentActor()->actorId())->sole();
        $resource = $agent->asResource();
        $inbox = $this->openInbox('Routes', [$resource]);

        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actor_id,
            $inbox->id,
            DriverRun::hashOf('token'),
            driver: TerminalDriver::class,
            workingFolder: None::create(),
        ));

        return [$resource, $run->id];
    }
}
