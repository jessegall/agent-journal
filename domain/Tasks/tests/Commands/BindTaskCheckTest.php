<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Contracts\ResultReceiptGate;
use App\Bus\Enums\CommandEntry;
use App\Processes\Contracts\ProcessRunRepository;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Enums\ResultOutcome;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\BindTaskCheck\BindTaskCheckCommand;
use Domain\Tasks\Commands\RunTaskCheck\RunTaskCheckCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Events\TaskCheckRecorded;
use Domain\Tasks\Exceptions\TaskCheckRefused;
use Domain\Tasks\Models\Task;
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
 * A worker makes a process run it opened a check of its current task run; the run's published result is bound to
 * that check once, and becomes the task's proof. A run of another caller is refused, and a receipt of a run no check
 * names binds nothing.
 */
#[TestsCommand(BindTaskCheckCommand::class)]
final class BindTaskCheckTest extends TestCase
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

    public function test_a_check_of_the_current_run_binds_its_receipt_once_and_shows_as_a_proof(): void
    {
        $command = 'acme verify';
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
            new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $ownerCheckId, operation: $command),
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $other, operation: $command),
            ),
            ProcessRunOfAnotherActor::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskCheckCommand($task->id, runNumber: 1, processRunId: $ownerCheckId, operation: $command),
            ),
            TaskCheckRefused::class,
        );

        $ownedReceipt = strtolower((string) Str::ulid());
        $looseReceipt = strtolower((string) Str::ulid());

        $this->assertReceipts([
            $ownedReceipt => self::passed($ownedReceipt, $ownerCheckId),
            $looseReceipt => self::passed($looseReceipt, (string) Str::ulid()),
        ]);

        $this->bind($ownedReceipt);
        $this->bind($ownedReceipt);
        $this->bind($looseReceipt);

        $check = TaskCheck::query()->where('task_id', $task->id)->sole();

        $this->assertSame(
            [$ownedReceipt, 'passed', 1],
            [$check->result_receipt_id, $check->outcome, $check->run_number],
        );

        Event::assertDispatchedTimes(TaskCheckRecorded::class, 1);

        $proofs = $this->app->make(TaskActivityRepository::class)->proofsOf($task->id, null, 10)->proofs;

        $this->assertSame(
            [[$command, 'passed', 1]],
            array_map(fn (TaskProof $proof) => [
                $proof->operation,
                $proof->outcome,
                $proof->runNumber,
            ], $proofs),
        );
    }

    private static function passed(string $receiptId, string $runId): PublishedResult
    {
        return new PublishedResult(
            $receiptId,
            $runId,
            'acme verify',
            ResultOutcome::Passed,
            CarbonImmutable::now(),
        );
    }

    private function bind(string $receiptId): void
    {
        $this->app->make(JournalCommandDispatcher::class)->runAsJournal(
            CommandEntry::Application,
            'task checks',
            new BindTaskCheckCommand($receiptId),
        );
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

    /**
     * @param  array<string, PublishedResult>  $receipts
     */
    private function assertReceipts(array $receipts): void
    {
        $this->app->instance(ResultReceiptGate::class, new readonly class($receipts) implements ResultReceiptGate
        {
            /**
             * @param  array<string, PublishedResult>  $receipts
             */
            public function __construct(private array $receipts) {}

            public function find(string $receiptId): Option
            {
                if (isset($this->receipts[$receiptId])) {
                    return Some::create($this->receipts[$receiptId]);
                }

                return None::create();
            }

            public function forSegment(string $runId): Option
            {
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
