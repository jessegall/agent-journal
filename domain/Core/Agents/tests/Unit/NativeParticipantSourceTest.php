<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Unit;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Jobs\RemoveFilesOfRetiredActor;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\SubagentFileChanges;
use Domain\Core\Agents\SubagentToolCalls;
use Domain\Core\Agents\Support\NativeParticipantSource;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

/**
 * Tests that what a native subagent did before it had a run of its own stays readable beside what it does since.
 */
#[EngineTest(NativeParticipantSource::class)]
final class NativeParticipantSourceTest extends EngineTestCase
{
    use RecordsNativeChildren;

    public function test_work_from_before_a_run_of_its_own_stays_with_the_subagent_and_goes_on_in_that_run(): void
    {
        $host = $this->host();
        $hostRunId = $this->terminalRunOf($host->actorId);
        $child = $this->startedChildOf($host, $hostRunId);

        $this->writeFile($hostRunId, '/work/before.php');

        $recorded = DriverRunHookCall::queryUnder(DriverRun::query())->count();
        $before = $this->pathsOf($child->id);
        $ownRun = $this->observedRunOf($child, $hostRunId);

        $this->assertSame(['/work/before.php'], $before);
        $this->assertSame($before, $this->pathsOf($child->id));
        $this->assertSame($recorded, DriverRunHookCall::queryUnder(DriverRun::query())->count());

        $this->writeFile($ownRun->id, '/work/since.php');

        $this->assertSame(['/work/since.php', '/work/before.php'], $this->pathsOf($child->id));

        $calls = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::all()->only($child->id),
            $this->app->make(SubagentToolCalls::class),
        );

        $this->assertCount(2, $calls->sole());
        $this->assertSame([], DriverRun::query()->findOrFail($hostRunId)->fileChanges()->byAgentItself()->get()->all());
    }

    public function test_history_of_a_subagent_whose_starter_is_gone_stays_and_wakes_nobody(): void
    {
        $host = $this->host();
        $hostRunId = $this->terminalRunOf($host->actorId);
        $child = $this->startedChildOf($host, $hostRunId);

        $this->writeFile($hostRunId, '/work/before.php');
        $this->dispatch(new EndDriverRunCommand($hostRunId));

        Queue::fakeExcept([RemoveFilesOfRetiredActor::class]);

        $this->dispatch(new DeleteAgentCommand($host->id, DeleteAgentData::new()));

        $kept = Agent::query()->findOrFail($child->id);

        $this->assertTrue($kept->findParent()->isEmpty());
        $this->assertSame(['/work/before.php'], $this->pathsOf($child->id));

        Queue::assertNothingPushed();
    }

    /**
     * The id of a run of the host at a terminal, whose hooks name the files that change.
     */
    private function terminalRunOf(string $hostActorId): string
    {
        $token = DriverRun::hashOf('token');

        return $this->dispatch(new CreateDriverRunCommand($hostActorId, '7', $token, TerminalDriver::class))->id;
    }

    /**
     * The files the subagent changed, the newest first.
     *
     * @return list<string>
     */
    private function pathsOf(string $agentId): array
    {
        $changes = $this->domain(AgentsApi::class)->findMany(
            AgentFilters::all()->only($agentId),
            $this->app->make(SubagentFileChanges::class),
        );

        return array_column($changes->sole(), 'path');
    }
}
