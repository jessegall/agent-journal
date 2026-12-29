<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Engine\Actors\Contracts\Actor;
use Domain\Tasks\Commands\CreateTaskLog\CreateTaskLogCommand;
use Domain\Tasks\Commands\NoteTaskWake\NoteTaskWakeCommand;
use Domain\Tasks\Commands\SettleStartedTasks\SettleStartedTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskLogData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\NotifyTaskChange;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(SettleStartedTasksCommand::class)]
final class SettleStartedTasksTest extends EngineTestCase
{
    use SeedsOnlineAgents;

    public function test_a_task_left_started_wakes_its_agent_and_stays(): void
    {
        $this->holdHandOuts();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        [$agent, $taskId] = $this->startedTask();

        $this->settle($agent);

        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
        $this->assertCount(1, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
    }

    public function test_a_second_look_before_the_agent_had_a_turn_takes_nothing_back(): void
    {
        $this->holdHandOuts();
        [$agent, $taskId] = $this->startedTask();

        $this->settle($agent);
        $this->settle($agent);

        $this->assertSame(TaskStatus::Started, $this->taskNow($taskId)->status);
    }

    public function test_a_task_left_standing_after_the_turn_goes_back_to_its_online_giver(): void
    {
        $this->holdHandOuts();
        [$agent, $taskId] = $this->startedTask();
        $user = $this->userComesOnline();

        $this->wakeAndHear($agent);
        $this->settle($agent);

        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
        $this->assertTrue($this->taskNow($taskId)->isHeldBy($user));
    }

    public function test_with_the_giver_away_the_agent_keeps_it_open(): void
    {
        $this->holdHandOuts();
        [$agent, $taskId] = $this->startedTask();

        $this->wakeAndHear($agent);
        $this->settle($agent);

        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
        $this->assertTrue($this->taskNow($taskId)->isHeldBy($agent));
    }

    public function test_a_log_line_wakes_the_agent_no_second_time(): void
    {
        $this->holdHandOuts();
        $jobs = Bus::fake([NotifyTaskChange::class]);
        [$agent, $taskId] = $this->startedTask();

        $this->wakeAndHear($agent);
        $this->asActor($agent, fn () => $this->dispatch(
            new CreateTaskLogCommand($taskId, CreateTaskLogData::new(text: 'Still waiting.')),
        ));
        $this->settle($agent);

        $this->assertCount(1, $jobs->dispatched(NotifyTaskChange::class)->where('news', TaskNews::StillStarted));
        $this->assertSame(TaskStatus::Open, $this->taskNow($taskId)->status);
    }

    public function test_a_task_that_comes_back_twice_needs_a_user(): void
    {
        $this->holdHandOuts();
        [$agent, $taskId] = $this->startedTask();

        $this->wakeAndHear($agent);
        $this->settle($agent);
        $this->start($agent, $taskId);
        $this->wakeAndHear($agent);
        $this->settle($agent);

        $task = $this->taskNow($taskId);
        $this->assertSame(TaskHolding::Lost, $task->holding);
        $this->assertTrue($task->holder_actor_id->isEmpty());
        $this->assertSame(__('tasks.holder.needed'), $task->waitLines()[0]->text);
    }

    /**
     * An online agent with a task a user gave it that it started.
     *
     * @return array{Actor, string}
     */
    private function startedTask(): array
    {
        $this->actor();
        $agent = $this->onlineAgent();
        $taskId = $this->taskFor($agent)->id;

        $this->start($agent, $taskId);

        return [$agent, $taskId];
    }

    /**
     * Starts the task as the agent.
     */
    private function start(Actor $agent, string $taskId): void
    {
        $command = new UpdateTaskCommand($taskId, UpdateTaskData::fromTaskStatus(TaskStatus::Started));

        $this->asActor($agent, fn () => $this->dispatch($command));
    }

    /**
     * Looks after the started tasks of the agent once.
     */
    private function settle(Actor $agent): void
    {
        $this->dispatch(new SettleStartedTasksCommand($agent->actorId()));
    }

    /**
     * Wakes the agent and has it begin a turn.
     */
    private function wakeAndHear(Actor $agent): void
    {
        $this->settle($agent);
        $this->dispatch(new NoteTaskWakeCommand($agent->actorId()));
    }
}
