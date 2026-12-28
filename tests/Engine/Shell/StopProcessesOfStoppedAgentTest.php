<?php

declare(strict_types=1);

namespace Tests\Engine\Shell;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Contracts\DriverLauncher;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Listeners\StopProcessesOfStoppedAgent;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDriver;

#[TestSubject(StopProcessesOfStoppedAgent::class)]
final class StopProcessesOfStoppedAgentTest extends EngineTestCase
{
    use SeedsAccounts;
    use StartsBackgroundProcesses;

    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    private const string EARLIER_INBOX_ID = '01JAAAAAAAAAAAAAAAAAAAAAAA';

    public function test_a_stopped_agent_leaves_nothing_running_and_nothing_in_the_line(): void
    {
        $agent = $this->busyAgent();

        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $processIds = [
            $this->backgroundProcessOf($agent, self::EARLIER_INBOX_ID, 'the server', 'npm start'),
            $this->backgroundProcessOf($agent, self::INBOX_ID, 'the tests', 'npm test'),
        ];

        $this->assertSame([ProcessStatus::Running, ProcessStatus::Queued], $this->statusesOf($processIds));

        $this->stopTurnOf($agent);

        $reasons = Process::query()->findMany($processIds)
            ->map(static fn (Process $process): StopReason => $process->stop_reason->get());

        $this->assertSame([ProcessStatus::Stopped, ProcessStatus::Stopped], $this->statusesOf($processIds));
        $this->assertSame([StopReason::AgentStopped], $reasons->unique()->values()->all());
    }

    public function test_the_process_of_another_agent_goes_on(): void
    {
        $agent = $this->busyAgent();
        $another = $this->newActor();
        $processId = $this->backgroundProcessOf($another, self::EARLIER_INBOX_ID, 'the build', 'npm run build');

        $this->stopTurnOf($agent);

        $this->assertSame([ProcessStatus::Running], $this->statusesOf([$processId]));
    }

    public function test_taking_an_agent_offline_stops_its_queued_and_running_work(): void
    {
        $agent = $this->busyAgent();
        $launcher = new RecordedDriver([]);
        $this->app->instance(DriverLauncher::class, $launcher);
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        $running = $this->backgroundProcessOf($agent, self::EARLIER_INBOX_ID, 'the server', 'npm start');
        $waiting = $this->backgroundProcessOf($agent, self::INBOX_ID, 'the tests', 'npm test');

        $this->assertSame([ProcessStatus::Running, ProcessStatus::Queued], $this->statusesOf([$running, $waiting]));

        $this->dispatch(new MarkActorOfflineCommand($agent->actorId()));

        $this->assertSame([ProcessStatus::Stopped, ProcessStatus::Stopped], $this->statusesOf([$running, $waiting]));
        $this->assertSame([$agent->actorId()], $launcher->stoppedContainers);
    }

    /**
     * An agent whose notices start no turn.
     */
    private function busyAgent(): Actor
    {
        Queue::fake([DeliverNotice::class]);

        $this->actor();

        return $this->agentActor();
    }

    /**
     * Stops the turn the agent works on.
     */
    private function stopTurnOf(Actor $agent): void
    {
        $run = $this->asActor($agent, fn () => $this->workInRun($agent, self::INBOX_ID));

        $this->dispatch(new StopDriverRunCommand($run->id));
    }

    /**
     * How the processes stand, in the order of their ids given.
     *
     * @param  list<string>  $processIds
     * @return list<ProcessStatus>
     */
    private function statusesOf(array $processIds): array
    {
        return array_map(
            static fn (string $id): ProcessStatus => Process::query()->findOrFail($id)->status,
            $processIds,
        );
    }
}
