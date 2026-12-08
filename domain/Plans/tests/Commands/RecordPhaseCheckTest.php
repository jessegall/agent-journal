<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Processes\Commands\AssessSegmentOutput\AssessSegmentOutputCommand;
use Domain\Plans\Commands\RecordPhaseCheck\RecordPhaseCheckCommand;
use Domain\Plans\Exceptions\PhaseCheckRefused;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\PhaseCheck;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\RunsAcmeRequests;
use Tests\Support\RefreshHookDatabase;

/**
 * A phase relies only on a current validated result receipt published after its tasks last changed; an evidence
 * run, a run without a result, a superseded receipt and a receipt from before the last task change are refused.
 */
#[TestsCommand(RecordPhaseCheckCommand::class)]
final class RecordPhaseCheckTest extends TestCase
{
    use RefreshHookDatabase;
    use RunsAcmeRequests;

    private const string OPERATION = 'acme verify';

    private Phase $phase;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
        $this->task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('Write it');

        $this->phase = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Checked phase')
            ->withPlan('Checked phase', fn (TestPlan $plan) => $plan
                ->addPhase('Build')->withPhase('Build', fn (TestPhase $phase) => $phase
                ->withTasks($this->task->assignmentIdentity())))
            ->phaseCalled('Build');

        $this->openAcmeRequest();
        $this->approvePair();
    }

    public function test_a_valid_receipt_is_recorded_on_the_phase(): void
    {
        $receipt = $this->receiptOf(0, self::PASSED_OUTPUT);

        $first = $this->journal->runAsStart(
            $this->start,
            new RecordPhaseCheckCommand($this->phase->id, ...$receipt),
        )->get()->id;
        $replay = $this->journal->runAsStart(
            $this->start,
            new RecordPhaseCheckCommand($this->phase->id, ...$receipt),
        )->get()->id;

        $check = PhaseCheck::query()->ofPhase($this->phase)->sole();
        $this->assertSame([$check->id, $check->id], [$first, $replay]);
        $this->assertSame('passed', $check->outcome);
        $this->assertSame(self::OPERATION, $check->operation);
    }

    public function test_a_run_without_a_result_and_a_superseded_receipt_are_refused(): void
    {
        $segment = $this->normalRun(0, self::PASSED_OUTPUT);

        $first = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new AssessSegmentOutputCommand($segment->process_run_id, $segment->id))->get()->id;

        $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new AssessSegmentOutputCommand($segment->process_run_id, $segment->id));

        $superseded = new RecordPhaseCheckCommand($this->phase->id, $segment->process_run_id, $first);

        $this->assertThrows(
            fn () => $this->journal->runAsStart($this->start, $superseded),
            PhaseCheckRefused::class,
        );

        $this->assertThrows(
            fn () => $this->journal->runAsStart(
                $this->start,
                new RecordPhaseCheckCommand(
                    $this->phase->id,
                    $segment->process_run_id,
                    'no-receipt-for-an-evidence-run',
                ),
            ),
            PhaseCheckRefused::class,
        );

        $phaseCheck = PhaseCheck::query()->count();
        $this->assertSame(0, $phaseCheck);
    }

    public function test_a_receipt_from_before_the_last_task_change_is_stale(): void
    {
        $receipt = $this->receiptOf(0, self::PASSED_OUTPUT);
        Task::query()->whereKey($this->task->id)->update(['updated_at' => now()->addMinute()]);

        $stale = new RecordPhaseCheckCommand($this->phase->id, ...$receipt);

        $this->assertThrows(
            fn () => $this->journal->runAsStart($this->start, $stale),
            PhaseCheckRefused::class,
        );
    }

    /**
     * @return array{string, string} the run's id and the id of its receipt
     */
    private function receiptOf(int $status, string $output): array
    {
        $segment = $this->normalRun($status, $output);
        $receipt = $this->journal->runAsStart($this->start, new AssessSegmentOutputCommand($segment->process_run_id, $segment->id))->get();

        return [$segment->process_run_id, $receipt->id];
    }
}
