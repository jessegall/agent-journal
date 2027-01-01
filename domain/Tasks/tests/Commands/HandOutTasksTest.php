<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Drivers\Claude\TerminalDriver;
use App\Drivers\Codex\AppServerDriver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Machine\MachineShares;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Presence\Commands\RecordActorPresence\RecordActorPresenceCommand;
use App\Engine\Sessions\Commands\CreateDriverRun\CreateDriverRunCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Commands\StopDriverRun\StopDriverRunCommand;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Jobs\HandOutNextGoal;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Profiles\Commands\AddHiddenProfileAgent\AddHiddenProfileAgentCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Commands\AddProjectFolderAgent\AddProjectFolderAgentCommand;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\ProjectFolderSource;
use Domain\Projects\Tests\Support\AllowsFolderAgents;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\HandOutTasks\HandOutTasksCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskPlace;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\HandOutTasks;
use Domain\Tasks\Jobs\ReturnUnbegunTask;
use Domain\Tasks\Jobs\SettleFreeAgent;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Domain\Tasks\Support\TaskReceivers;
use Domain\Tasks\Tests\Support\SeedsOnlineAgents;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ProfilesDomain::class)]
#[TestSubject(HandOutTasksCommand::class)]
final class HandOutTasksTest extends EngineTestCase
{
    use AllowsFolderAgents;
    use CountsDatabaseQueries;
    use SeedsNativeHosts;
    use SeedsOnlineAgents;

    public function test_the_command_puts_the_hand_out_of_the_project_on_the_queue(): void
    {
        $this->holdHandOuts();
        $this->actor();

        $this->dispatch(new HandOutTasksCommand(new Some('01jabcdefghjkmnpqrstvwxyz0')));

        Queue::assertPushed(
            HandOutTasks::class,
            static fn (HandOutTasks $job): bool => $job->projectId->getOrElse('') === '01jabcdefghjkmnpqrstvwxyz0',
        );
    }

    public function test_each_free_agent_is_given_its_next_task_and_told_of_it(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $holder = $this->onlineAgent();
        $taker = $this->onlineAgent();
        $own = $this->taskFor($holder);
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertSame(TaskStatus::Started, $this->taskNow($own->id)->status);
        $this->assertSame(TaskStatus::Started, $this->taskNow($free->id)->status);
        $this->assertTrue($this->taskNow($free->id)->isHeldBy($taker));

        foreach ([$holder, $taker] as $told) {
            Queue::assertPushed(
                StartWithNotice::class,
                static fn (StartWithNotice $job): bool => $job->actorId === $told->actorId(),
            );
        }
    }

    public function test_an_agent_that_is_offline_in_a_turn_stopped_or_dismissed_gets_none(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $offline = $this->onlineAgent();
        $busy = $this->onlineAgent();
        $stopped = $this->onlineAgent();
        [, $child] = $this->assignedFamily();
        $tasks = [$this->taskFor($offline), $this->taskFor($busy), $this->taskFor($stopped), $this->taskFor($child)];

        $this->dispatch(new MarkActorOfflineCommand($offline->actorId()));
        $this->workInRun($busy, $this->openInbox('Busy', [$user, $busy])->id);
        $this->stopTurnOf($stopped, $this->openInbox('Stopped', [$user, $stopped])->id);
        $this->dismissAfterReport($child);
        $this->dispatch(new RecordActorPresenceCommand($child->actorId));

        $this->handOut();

        foreach ($tasks as $task) {
            $this->assertSame(TaskStatus::Open, $this->taskNow($task->id)->status);
        }
    }

    public function test_an_agent_that_does_work_another_gave_it_takes_no_task_nobody_has(): void
    {
        $this->holdHandOuts();
        $this->actor();
        [, $child] = $this->assignedFamily();
        $this->dispatch(new RecordActorPresenceCommand($child->actorId));
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertSame(TaskStatus::Open, $this->taskNow($free->id)->status);
    }

    public function test_an_agent_whose_last_turn_failed_is_free_again_only_after_a_turn_that_did_not(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $agent = $this->onlineAgent();
        $inboxId = $this->openInbox('Work', [$user, $agent])->id;
        $task = $this->taskFor($agent);
        $this->dispatch(new EndDriverRunCommand($this->workInRun($agent, $inboxId)->id, hasFailed: true));

        $this->handOut();
        $held = $this->taskNow($task->id)->status;
        $this->dispatch(new EndDriverRunCommand($this->workInRun($agent, $inboxId)->id));
        $this->handOut();

        $this->assertSame(TaskStatus::Open, $held);
        $this->assertSame(TaskStatus::Started, $this->taskNow($task->id)->status);
    }

    public function test_a_child_that_ran_inside_the_driver_of_another_is_never_given_a_task(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $host = $this->host();
        $child = $this->startedChildOf($host, $this->runOf($host->actorId, 'claude'));
        $this->dispatch(new RecordActorPresenceCommand($child->actorId));
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertFalse($this->taskNow($free->id)->holder_actor_id->select($child->actorId)->isDefined());
    }

    public function test_a_task_nobody_has_goes_to_no_agent_of_another_user(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $this->actor();
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertFalse($this->taskNow($free->id)->holder_actor_id->isDefined());
        $this->assertSame(TaskStatus::Open, $this->taskNow($free->id)->status);
        $this->assertNotSame('', $agent->actorId());
    }

    public function test_a_task_that_has_a_holder_asks_that_holder_alone(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $holder = $this->onlineAgent();
        $this->onlineAgent();
        $task = $this->taskFor($holder);
        $this->unassignedTask();
        Queue::fake([HandOutNextGoal::class]);

        $this->app->call([HandOutTasks::of($this->taskNow($task->id)), 'handle']);

        $this->assertOnlyAsked($holder);
    }

    public function test_while_every_open_task_has_a_holder_a_project_asks_nobody_else(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $holder = $this->onlineAgent();
        $this->onlineAgent();
        $this->taskFor($holder);
        Queue::fake([HandOutNextGoal::class]);

        $this->handOut();

        $this->assertOnlyAsked($holder);
    }

    public function test_a_task_nobody_has_asks_every_free_agent(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->onlineAgent();
        $this->onlineAgent();
        $this->unassignedTask();
        Queue::fake([HandOutNextGoal::class]);

        $this->handOut();

        Queue::assertPushedTimes(HandOutNextGoal::class, 1);
        Queue::assertPushed(
            HandOutNextGoal::class,
            static fn (HandOutNextGoal $job): bool => count($job->chained) === 1,
        );
    }

    public function test_an_agent_that_never_ran_comes_before_one_that_did(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $worked = $this->onlineAgent();
        $rested = $this->onlineAgent();
        $run = $this->workInRun($worked, $this->openInbox('Work', [$user, $worked])->id);
        $this->dispatch(new EndDriverRunCommand($run->id));
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertTrue($this->taskNow($free->id)->isHeldBy($rested));
    }

    public function test_nothing_is_handed_out_where_agents_choose_or_in_a_project_none_of_them_works_in(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $task = $this->taskFor($agent);

        $this->handOut(new Some('01jabcdefghjkmnpqrstvwxyz0'));
        $this->dispatch(new UpdateSettingCommand(TasksRootState::AGENTS_CHOOSE, true));
        $this->handOut();

        $this->assertSame(TaskStatus::Open, $this->taskNow($task->id)->status);
    }

    public function test_an_agent_the_journal_uses_itself_gets_none(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $hidden = $this->onlineAgent();
        $data = CreateProfileData::validateAndCreate([
            'name' => 'Helper',
            'driver' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Help.',
        ]);
        $this->dispatch(new AddHiddenProfileAgentCommand('tasks.test', $hidden->actorId(), $data));
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertSame(TaskStatus::Open, $this->taskNow($free->id)->status);
    }

    public function test_no_more_agents_are_woken_than_may_work_at_once(): void
    {
        $this->holdHandOuts();
        $user = $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 3));
        $busy = $this->onlineAgent();
        $this->workInRun($busy, $this->openInbox('Busy', [$user, $busy])->id);
        $agents = array_map(fn (int $number): Actor => $this->onlineAgent(), range(1, 4));
        $tasks = array_map(fn (Actor $agent): string => $this->taskFor($agent)->id, $agents);

        $this->handOut();
        $this->handOut();

        $this->assertSame(2, $this->startedCount());
        $this->assertCount(4, $tasks);
    }

    public function test_a_hundred_open_tasks_of_resting_agents_wake_no_more_than_the_limit(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(MachineShares::AGENTS_AT_ONCE, 3));
        $agents = array_map(fn (int $number): Actor => $this->onlineAgent(), range(1, 8));
        $this->fillWithTasks($agents, 100);

        $this->handOut();
        $this->handOut();

        $this->assertSame(3, $this->startedCount());
        Queue::assertPushed(StartWithNotice::class, 3);
    }

    public function test_an_agent_that_takes_no_new_tasks_gets_none_until_it_takes_them_again(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $agent = $this->onlineAgent();
        $this->switchNewTasks($agent, false);
        $own = $this->taskFor($agent);
        $free = $this->unassignedTask();

        $this->handOut();

        $this->assertSame(TaskStatus::Open, $this->taskNow($own->id)->status);
        $this->assertTrue($this->taskNow($free->id)->holder_actor_id->isEmpty());
        $this->assertSame([__('tasks.waits.takes_no_new')], array_column($this->taskNow($own->id)->waitLines(), 'text'));

        $this->switchNewTasks($agent, true);
        $this->handOut();

        $this->assertSame(TaskStatus::Started, $this->taskNow($own->id)->status);
    }

    public function test_a_hard_task_waits_for_a_model_that_reaches_it(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->onlineAgent('gpt-6-luna');
        $hard = $this->unassignedTask(complexity: 5);

        $this->handOut();

        $this->assertSame(TaskStatus::Open, $this->taskNow($hard->id)->status);
        $this->assertSame([__('tasks.waits.stronger_model')], array_column($this->taskNow($hard->id)->waitLines(), 'text'));

        $strong = $this->onlineAgent('gpt-6.3-astra');
        $this->handOut();

        $this->assertTrue($this->taskNow($hard->id)->isHeldBy($strong));
    }

    #[TestWith([false])]
    #[TestWith([true])]
    public function test_a_free_project_task_reaches_an_idle_container_agent_of_that_project(bool $madeEasier): void
    {
        Queue::fake([HandOutTasks::class, ReturnUnbegunTask::class, SettleFreeAgent::class, StartWithNotice::class]);
        $user = $this->actor();
        $project = $this->readyProject('/projects/atlas');
        $other = $this->readyProject('/projects/borealis');
        $docker = $this->agentsDocker();
        [$outsider, $otherCopy] = $this->hostWithCopy($other, $docker, FolderMode::SeparateCopy);
        [$worker, $copy] = $this->hostWithCopy($project, $docker, FolderMode::SeparateCopy);

        foreach ([[$outsider, $otherCopy], [$worker, $copy]] as [$agent, $checkout]) {
            $inbox = $this->openInbox('Work', [$user, $agent]);
            $token = DriverRun::hashOf($agent->actorId);
            $command = new CreateDriverRunCommand(
                $agent->actorId,
                $inbox->id,
                $token,
                AppServerDriver::class,
                DriverRunType::Turn,
                workingFolder: new Some(ProjectFolderSource::FOLDER),
                folderKey: new Some($checkout->mountKey()),
            );
            $run = $this->dispatch($command);
            $this->dispatch(new EndDriverRunCommand($run->id));
        }

        $this->dispatch(new MarkActorOfflineCommand($worker->actorId));
        $this->dispatch(new RecordActorPresenceCommand($outsider->actorId));
        $complexity = $madeEasier ? 5 : 1;
        $data = CreateTaskData::new(
            title: 'Write the docs',
            holder: TaskReceivers::ANYONE,
            project: $project->id,
            complexity: $complexity,
        );
        $task = $this->dispatch(new CreateTaskCommand($data));

        if ($madeEasier) {
            $this->dispatch(new RecordActorPresenceCommand($worker->actorId));
            $this->runLatestHandOutFor($project->id);
            $this->assertSame(TaskStatus::Open, $this->taskNow($task->id)->status);
            $this->dispatch(new MarkActorOfflineCommand($worker->actorId));
            $easier = UpdateTaskData::new(complexity: 1);
            $this->dispatch(new UpdateTaskCommand($task->id, $easier));
        }

        $this->runLatestHandOutFor($project->id);
        $this->assertSame(TaskStatus::Open, $this->taskNow($task->id)->status);

        $this->dispatch(new RecordActorPresenceCommand($worker->actorId));
        $this->runLatestHandOutFor($project->id);

        $started = $this->taskNow($task->id);
        $this->assertTrue($started->isHeldBy($worker));
        $this->assertSame(TaskStatus::Started, $started->status);
        Queue::assertPushed(
            StartWithNotice::class,
            static fn (StartWithNotice $job): bool => $job->actorId === $worker->actorId,
        );
    }

    #[TestWith([1, 'gpt-6-luna'])]
    #[TestWith([null, 'gpt-6.1-terra'])]
    #[TestWith([5, 'gpt-6.3-astra'])]
    public function test_of_the_free_agents_the_model_of_the_least_reach_that_still_does_it_gets_a_task(
        int|null $complexity,
        string $model,
    ): void {
        $this->holdHandOuts();
        $this->actor();
        $agents = [];

        foreach (['gpt-6.3-astra', 'gpt-6.1-terra', 'gpt-6-luna'] as $name) {
            $agents[$name] = $this->onlineAgent($name);
        }

        $task = $this->unassignedTask(complexity: $complexity);

        $this->handOut();

        $this->assertTrue($this->taskNow($task->id)->isHeldBy($agents[$model]));
    }

    public function test_a_round_asks_no_more_with_twenty_agents_free_than_with_two(): void
    {
        $this->holdHandOuts();
        $this->actor();
        $this->onlineAgent();
        $this->onlineAgent();
        $this->unassignedTask();
        Queue::fake([HandOutTasks::class, HandOutNextGoal::class]);
        $few = $this->questionsOfRound();

        foreach (range(1, 18) as $number) {
            $this->onlineAgent();
        }

        $this->assertSame($few, $this->questionsOfRound());
    }

    public function test_a_round_of_a_project_asks_no_more_with_twenty_agents_free_than_with_two(): void
    {
        $this->holdHandOuts();
        $project = $this->projectWithFolderAgents($this->actor());
        $first = $this->agentIn($project);
        $this->agentIn($project);
        $this->taskIn($project, $first);
        Queue::fake([HandOutTasks::class, HandOutNextGoal::class]);
        $projectId = new Some($project->id);
        $few = $this->questionsOfRound($projectId);

        foreach (range(1, 18) as $number) {
            $this->agentIn($project);
        }

        $this->assertSame($few, $this->questionsOfRound($projectId));
        Queue::assertPushed(HandOutNextGoal::class);
    }

    /**
     * An agent that is online and works in the project.
     */
    private function agentIn(Project $project): Actor
    {
        $agent = $this->onlineAgent();

        $this->asActor($agent, fn () => $this->dispatch(new AddProjectFolderAgentCommand($project->id)));

        return $agent;
    }

    /**
     * An open task of the project for the holder.
     */
    private function taskIn(Project $project, Actor $holder): void
    {
        $data = CreateTaskData::new(title: 'Fix the pipe', holder: $holder->actorId(), project: $project->id);

        $this->dispatch(new CreateTaskCommand($data));
    }

    /**
     * How many questions of the database one hand-out round takes.
     */
    private function questionsOfRound(Option $projectId = new None()): int
    {
        $this->handOut($projectId);

        return count($this->questionsOf(fn () => $this->handOut($projectId)));
    }

    /**
     * Hands out the tasks as the queue does.
     *
     * @param  Option<string>  $projectId
     */
    private function handOut(Option $projectId = new None()): void
    {
        $this->app->call([new HandOutTasks($projectId), 'handle']);
    }

    /**
     * Runs the last queued hand-out for the project.
     */
    private function runLatestHandOutFor(string $projectId): void
    {
        $job = Queue::pushed(
            HandOutTasks::class,
            static fn (HandOutTasks $job): bool => $job->projectId->select($projectId)->isDefined(),
        )->last();

        $this->assertInstanceOf(HandOutTasks::class, $job);
        $this->app->call($job->handle(...));
    }

    /**
     * Fails when the next task was looked up for another agent, or for none.
     */
    private function assertOnlyAsked(Actor $agent): void
    {
        Queue::assertPushedTimes(HandOutNextGoal::class, 1);
        Queue::assertPushed(
            HandOutNextGoal::class,
            static fn (HandOutNextGoal $job): bool => $job->actorId === $agent->actorId(),
        );
    }

    /**
     * Gives the agent a terminal run a user stopped.
     */
    private function stopTurnOf(Actor $agent, string $inboxId): void
    {
        $run = $this->dispatch(new CreateDriverRunCommand(
            $agent->actorId(),
            $inboxId,
            DriverRun::hashOf('token'),
            TerminalDriver::class,
            DriverRunType::Terminal,
        ));

        $this->dispatch(new StopDriverRunCommand($run->id));
    }

    /**
     * How many tasks are started.
     */
    private function startedCount(): int
    {
        return Task::query()->withStatuses(TaskStatus::Started)->count();
    }

    /**
     * Gives the agents so many open tasks, one after another.
     *
     * @param  list<Actor>  $holders
     * @param  int  $count
     */
    #[WritesRecords('a hundred open tasks as an upgrade finds them, more than commands make in the time of a test')]
    private function fillWithTasks(array $holders, int $count): void
    {
        $tasks = array_map(static fn (int $number): array => [
            'id' => strtolower((string) Str::ulid()),
            'actor_id' => $holders[0]->actorId(),
            'number' => 1000 + $number,
            'title' => "Fix socket {$number}",
            'status' => TaskStatus::Open->value,
            'holder_actor_id' => $holders[$number % count($holders)]->actorId(),
            'holding' => TaskHolding::Held->value,
            'place' => TaskPlace::Outside->value,
            'created_at' => now(),
            'updated_at' => now(),
        ], range(1, $count));

        DB::table('tasks')->insert($tasks);
    }
}
