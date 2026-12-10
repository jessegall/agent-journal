<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Commands;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;
use App\Processes\Models\SegmentRun;
use Domain\Tasks\Commands\BindTaskVerification\BindTaskVerificationCommand;
use Domain\Tasks\Commands\RunTaskVerification\RunTaskVerificationCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Dtos\TaskProof;
use Domain\Tasks\Events\TaskVerificationRecorded;
use Domain\Tasks\Exceptions\TaskVerificationRefused;
use Domain\Tasks\Listeners\BindTaskVerificationResult;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskVerification;
use Domain\Tasks\Support\Exceptions\ProcessRunOfAnotherActor;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Domain\Tasks\Tests\TestCase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * A worker makes a process run it opened a check of its current task run; the run's published result is bound to
 * that check once, and becomes the task's proof. A run of another caller is refused, and a receipt of a run no check
 * names binds nothing.
 */
#[TestsCommand(BindTaskVerificationCommand::class)]
final class BindTaskVerificationTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_verification_of_the_current_run_binds_its_receipt_once_and_shows_as_a_proof(): void
    {
        $command = 'acme verify';
        Event::fake([TaskVerificationRecorded::class]);
        $task = $this->tasks()->createTask('task');
        $other = (string) Str::ulid();

        $this->journal->actAsUserId($this->journal->ownerUser()->id);
        $ownerVerification = $this->journal->createAdmittedProcessRun('check', 'acme verify');
        $ownerVerificationId = $ownerVerification->id;
        $this->runCommand(new StartTaskCommand($task->id));

        $this->runCommand(
            new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $ownerVerificationId, operation: $command),
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $other, operation: $command),
            ),
            ProcessRunOfAnotherActor::class,
        );

        $this->assertThrows(
            fn () => $this->runCommand(
                new RunTaskVerificationCommand($task->id, runNumber: 1, processRunId: $ownerVerificationId, operation: $command),
            ),
            TaskVerificationRefused::class,
        );

        $ownedReceipt = $this->publishedReceiptOf($this->endedSegmentOf($ownerVerification, 0, self::PASSED_OUTPUT));
        $looseSegment = $this->normalRun(0, self::PASSED_OUTPUT);
        $looseRun = $looseSegment->process_run_id;
        $looseReceipt = $this->publishedReceiptOf($looseSegment);

        $this->bind($ownerVerificationId, $ownedReceipt);
        $this->bind($ownerVerificationId, $ownedReceipt);
        $this->bind($looseRun, $looseReceipt);

        $verification = TaskVerification::query()->where('task_id', $task->id)->sole();

        $this->assertSame(
            [$ownedReceipt, 'passed', 1],
            [$verification->result_receipt_id, $verification->outcome, $verification->run_number],
        );

        Event::assertDispatchedTimes(TaskVerificationRecorded::class, 1);

        $proofs = Task::query()->findOrFail($task->id)->proofPage(null, 10)->proofs;

        $actual = array_map(fn (TaskProof $proof) => [
            $proof->operation,
            $proof->outcome,
            $proof->runNumber,
        ], $proofs);
        $this->assertSame(
            [[$command, 'passed', 1]],
            $actual,
        );
    }

    /**
     * The id of the receipt the approved acme reader publishes for the ended segment.
     */
    private function publishedReceiptOf(SegmentRun $segment): string
    {
        $command = new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id);

        return $this->journal->asSystem($command)->get()->id;
    }

    private function bind(string $runId, string $receiptId): void
    {
        $this->app->make(JournalCommandDispatcher::class)->run(BindTaskVerificationResult::ENTRY, new BindTaskVerificationCommand($runId, $receiptId));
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
