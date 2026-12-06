<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\CommandBus;
use App\Processes\Contracts\ProcessRunRepository;
use Domain\Tasks\Commands\RunTaskCheck\RunTaskCheckCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Events\TaskCheckRecorded;
use Domain\Tasks\Exceptions\TaskCheckRefused;
use Domain\Tasks\Models\TaskCheck;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\TestId;

/**
 * A worker makes a process run it opened a check of its current task run, once; a run of another caller and the
 * same run named again are refused.
 */
#[TestsCommand(RunTaskCheckCommand::class)]
final class RunTaskCheckTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'tasks',
        'task_runs',
        'task_history',
        'task_checks',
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

    public function test_a_check_runs_for_the_current_run_once_and_another_actors_run_is_refused(): void
    {
        Event::fake([TaskCheckRecorded::class]);
        $task = $this->tasks()->createTask('task');
        $ownerCheckId = (string) Str::ulid();
        $other = (string) Str::ulid();

        $this->actorsAre([
            $ownerCheckId => ActorReference::of($this->journal->ownerUser()),
            $other => ActorReference::ofClass(User::class, TestId::of(9)),
        ]);

        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $this->runCommand(new StartTaskCommand($task->id));

        $this->runCommand(
            new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $ownerCheckId, operation: 'acme verify'),
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $other, operation: 'acme verify'),
            ),
            ProcessRunOfAnotherActor::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $ownerCheckId, operation: 'acme verify'),
            ),
            TaskCheckRefused::class,
        );

        $check = TaskCheck::query()->where('task_id', $task->id)->sole();

        $this->assertSame([1, null], [$check->run_number, $check->result_receipt_id]);
    }

    /**
     * @param  array<string, ActorReference>  $actors
     */
    private function actorsAre(array $actors): void
    {
        $this->app->instance(ProcessRunRepository::class, new readonly class($actors) implements ProcessRunRepository
        {
            /**
             * @param  array<string, ActorReference>  $actors
             */
            public function __construct(private array $actors) {}

            public function actorOf(string $runId): Option
            {
                if (isset($this->actors[$runId])) {
                    return Some::create($this->actors[$runId]);
                }

                return None::create();
            }
        });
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
