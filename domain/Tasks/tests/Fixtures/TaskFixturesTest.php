<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Fixtures;

use Domain\Tasks\Commands\FinishTask\FinishTaskCommand;
use Domain\Tasks\Commands\LogTaskRun\LogTaskRunCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Exceptions\TaskRunTaken;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Tests\TestCase;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\RefreshHookDatabase;

/**
 * Tasks arranged by name through the journal: a task is open until a named agent starts it, the task is assigned to that
 * agent, a competing start is refused with no second run, and waits are met, outstanding or skipped.
 */
final class TaskFixturesTest extends TestCase
{
    private const string TASK = 'Write it';

    use RefreshHookDatabase;

    private TaskFixtureBuilder $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->agent('Ada')->agent('Grace', 'read-only-subagent');
        $this->tasks = $this->journal->fixtures(TaskFixtureBuilder::class);
    }

    public function test_a_task_is_open_and_owned_by_the_owner_until_it_is_started(): void
    {
        $this->tasks->task(self::TASK)->withTask(self::TASK, fn (TestTask $task) => $task->assertRunCount(0));

        $task = $this->tasks->taskCalled(self::TASK);

        $this->assertSame([TaskStatus::Open, $this->journal->ownerUser()->id], [$task->status, $task->creator_id]);
    }

    public function test_a_created_task_is_given_back_and_still_found_by_its_name(): void
    {
        $task = $this->tasks->createTask(self::TASK);

        $this->assertTrue($task->is($this->tasks->taskCalled(self::TASK)));
    }

    public function test_a_started_task_is_held_by_the_named_agent_and_its_log_is_alone(): void
    {
        $this->tasks->task(self::TASK)->startRun(self::TASK, 'Ada')->assertStarted(self::TASK, holderName: 'Ada');

        $this->journal->run(new LogTaskRunCommand($this->tasks->taskCalled(self::TASK)->id, 1, 'Begun.'));

        $this->tasks->withTask(self::TASK, fn (TestTask $task) => $task
            ->assertRunCount(1))->assertLog(self::TASK, 1, ['Begun.']);
    }

    public function test_a_competing_start_is_refused_and_no_second_run_exists(): void
    {
        $this->tasks->task(self::TASK)->startRun(self::TASK, 'Ada');

        $this->journal->assertRefused(TaskRunTaken::class, fn () => $this->tasks->startRun(self::TASK, 'Grace'));

        $this->tasks->withTask(self::TASK, fn (TestTask $task) => $task
            ->assertRunCount(1))->assertStarted(self::TASK, holderName: 'Ada');
    }

    public function test_a_wait_is_outstanding_until_its_prerequisite_finishes_or_it_is_skipped(): void
    {
        $this->tasks->task('Design')->task('Build')->task('Ship')->waitFor(
            'Build',
            'Design',
        )->waitFor('Ship', 'Design');

        $this->tasks->withTask('Build', fn (TestTask $task) => $task
            ->assertWait('Design', isSatisfied: false))->skipWait('Ship', 'Design', 'Not needed.');

        $this->tasks->startRun('Design', 'Ada');
        $this->journal->run(new FinishTaskCommand($this->tasks->taskCalled('Design')->id, 1, 'Done.'));

        $this->tasks->withTask('Build', fn (TestTask $task) => $task->assertWait('Design', isSatisfied: true))
            ->withTask('Ship', fn (TestTask $task) => $task->assertWait('Design', isSatisfied: true, isSkipped: true));
    }

    public function test_an_agents_refused_start_is_found_as_its_open_start_wait(): void
    {
        $this->tasks->task('Design')->task('Ship')->waitFor('Ship', 'Design');

        $this->journal->actAs('Ada')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $this->journal->run(new StartTaskCommand($this->tasks->taskCalled('Ship')->id))->get(),
        );

        $this->tasks->withTask('Ship', fn (TestTask $task) => $task->assertOpenStartWaits(1)->assertStartWaitEnd(null));
        $this->assertSame($this->tasks->taskCalled('Ship')->id, $this->tasks->startWaitOf('Ship')->task_id);
    }

    public function test_a_task_in_a_state_stands_in_it_with_no_run_and_the_owner_as_creator(): void
    {
        $task = $this->tasks->taskIn('Blocked work', TaskStatus::Blocked)->taskCalled('Blocked work');

        $this->assertSame([TaskStatus::Blocked, $this->journal->ownerUser()->id], [$task->status, $task->creator_id]);

        $this->tasks->withTask('Blocked work', fn (TestTask $task) => $task->assertRunCount(0));
    }

    public function test_a_finished_and_a_cancelled_task_keep_their_outcome_and_reason(): void
    {
        $cancelReason = 'Out of scope.';
        $finished = $this->tasks->finishedTask('Shipped', 'Merged.')->taskCalled('Shipped');
        $cancelled = $this->tasks->cancelledTask('Dropped', $cancelReason)->taskCalled('Dropped');

        $this->assertSame(
            [TaskStatus::Finished, 'Merged.', TaskStatus::Cancelled, $cancelReason],
            [$finished->status, $finished->result_note, $cancelled->status, $cancelled->cancel_reason],
        );
    }

    public function test_the_run_of_a_number_and_the_current_run_are_the_started_run(): void
    {
        $this->tasks->task(self::TASK)->startRun(self::TASK, 'Ada');

        $run = $this->tasks->runOf(self::TASK, 1);

        $this->assertSame([1, $run->id], [$run->run_number, $this->tasks->currentRunOf(self::TASK)->id]);

        $this->assertThrows(fn () => $this->tasks->runOf(self::TASK, 2), AssertionFailedError::class);
        $this->assertThrows(fn () => $this->tasks->task('Idle')->currentRunOf('Idle'), AssertionFailedError::class);
    }
}
