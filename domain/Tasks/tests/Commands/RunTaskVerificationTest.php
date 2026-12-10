<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use Domain\Tasks\Commands\RunTaskVerification\RunTaskVerificationCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Events\TaskVerificationRecorded;
use Domain\Tasks\Exceptions\TaskVerificationRefused;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A worker makes a process run it opened a check of its current task run, once; a run of another caller and the
 * same run named again are refused.
 */
#[TestsCommand(RunTaskVerificationCommand::class)]
final class RunTaskVerificationTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'task_history',
        'task_verifications',
        'agents',
        'agent_sessions',
        'agent_stacks',
        'assignments',
        'shell_receipts',
        'number_groups',
        'inboxes',
        'inbox_members',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_verification_runs_for_the_current_run_once_and_another_actors_run_is_refused(): void
    {
        Event::fake([TaskVerificationRecorded::class]);
        $task = $this->tasks()->createTask('task');
        $other = (string) Str::ulid();

        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $ownerVerificationId = $this->journal->createAdmittedProcessRun('check', 'acme verify')->id;
        $this->runCommand(new StartTaskCommand($task->id));

        $this->runCommand(
            new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $ownerVerificationId, operation: 'acme verify'),
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $other, operation: 'acme verify'),
            ),
            ProcessRunOfAnotherActor::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $ownerVerificationId, operation: 'acme verify'),
            ),
            TaskVerificationRefused::class,
        );

        $verification = TaskVerification::query()->where('task_id', $task->id)->sole();

        $this->assertSame([1, null], [$verification->run_number, $verification->result_receipt_id]);
    }

    private function runCommand(object $command): void
    {
        $this->app->make(CommandBus::class)->run($command);
    }

    private function tasks(): TaskFixtureBuilder
    {
        return $this->journal->fixtures(TaskFixtureBuilder::class);
    }
}
