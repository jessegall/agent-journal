<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Engine\Shell\Enums\ProcessStatus;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Domain\Core\Agents\Commands\StopAgentProcesses\StopAgentProcessesCommand;
use Domain\Core\Agents\Events\AgentProcessesStopped;
use Domain\Core\Agents\Exceptions\AgentRefused;
use Domain\Core\Agents\Jobs\DeliverNotice;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Agents\Tests\Support\StartsBackgroundProcesses;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(StopAgentProcessesCommand::class)]
final class StopAgentProcessesTest extends EngineTestCase
{
    use SeedsAssignments;
    use StartsBackgroundProcesses;

    /**
     * The inbox id.
     */
    private const string INBOX_ID = '01JBBBBBBBBBBBBBBBBBBBBBBB';

    public function test_the_agent_above_stops_all_of_them_at_once_and_none_of_them_starts(): void
    {
        Queue::fake([DeliverNotice::class]);

        [$parent, $child] = $this->assignedFamily();
        $processIds = $this->processesOf($child, 3);

        $this->mockLauncher()->shouldNotReceive('start');
        $this->recordEvents();

        $stoppedIds = $this->asActor(
            $parent,
            fn (): array => $this->dispatch(new StopAgentProcessesCommand($child->id)),
        );

        $stopped = Process::query()->findMany($processIds);

        $this->assertEqualsCanonicalizing($processIds, $stoppedIds);
        $this->assertSame([ProcessStatus::Stopped], $stopped->pluck('status')->unique()->values()->all());
        $this->assertTrue($stopped->every(
            static fn (Process $process): bool => $process->stop_reason->get() === StopReason::AllRequested
                && $process->stopper_actor_id->get() === $parent->actorId(),
        ));
        $this->assertRaisedTimes(AgentProcessesStopped::class, 1);
    }

    public function test_a_stop_by_another_gives_the_agent_one_notice_and_a_stop_by_itself_none(): void
    {
        Queue::fake([DeliverNotice::class]);

        [$parent, $child] = $this->assignedFamily();

        $this->processesOf($child, 2);
        $this->asActor($child, fn (): array => $this->dispatch(new StopAgentProcessesCommand($child->id)));

        Queue::assertNotPushed(DeliverNotice::class);

        $labels = array_map(
            static fn (string $id): string => "tests ({$id})",
            Process::query()->findMany($this->processesOf($child, 2))
                ->map(static fn (Process $process): string => (string) $process->number->get())->all(),
        );

        $this->asActor($parent, fn (): array => $this->dispatch(new StopAgentProcessesCommand($child->id)));

        $notices = Queue::pushed(DeliverNotice::class)
            ->map(static fn (DeliverNotice $job): string => $job->notice)
            ->all();

        $this->assertCount(1, $notices);
        $this->assertStringContainsString(
            $this->domain(ActorNameReader::class)->nameOf($parent->actorId()),
            $notices[0],
        );

        foreach ($labels as $label) {
            $this->assertStringContainsString($label, $notices[0]);
        }
    }

    public function test_an_agent_with_nothing_running_gets_no_notice(): void
    {
        [$parent, $child] = $this->assignedFamily();

        $this->recordEvents();

        $stoppedIds = $this->asActor(
            $parent,
            fn (): array => $this->dispatch(new StopAgentProcessesCommand($child->id)),
        );

        $this->assertSame([], $stoppedIds);
        $this->assertNotRaised(AgentProcessesStopped::class);
    }

    public function test_an_agent_cannot_stop_the_processes_of_the_agent_above_it(): void
    {
        [$parent, $child] = $this->assignedFamily();

        $this->expectExceptionObject(AgentRefused::stopOfProcesses($parent->name));

        $this->asActor($child, fn (): array => $this->dispatch(new StopAgentProcessesCommand($parent->id)));
    }

    /**
     * Has the agent start this many processes, of which one runs at a time, and gives their ids.
     *
     * @param  Actor  $agent
     * @param  int  $count
     * @return list<string>
     */
    private function processesOf(Actor $agent, int $count): array
    {
        $this->dispatch(new UpdateSettingCommand(ProcessQueue::LIMIT, 1));

        return array_map(
            fn (): string => $this->backgroundProcessOf($agent, self::INBOX_ID, 'tests', 'npm test'),
            range(1, $count),
        );
    }
}
