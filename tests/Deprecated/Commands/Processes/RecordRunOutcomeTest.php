<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Processes\Commands\RecordRunOutcome\RecordRunOutcomeCommand;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunResultSource;
use App\Deprecated\Processes\Models\ProcessRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A run keeps the first result recorded for it: a signed result corrects a provisional one without a second outcome, loss evidence
 * after an authoritative result changes nothing, and a second authoritative result that disagrees is kept as a
 * conflict.
 */
#[TestsCommand(RecordRunOutcomeCommand::class)]
final class RecordRunOutcomeTest extends TestCase
{
    use RefreshHookDatabase;

    private ProcessRun $run;

    protected function setUp(): void
    {
        parent::setUp();

        $this->run = $this->journal->owner()->agent('Runner')->actAs('Runner')->createProcessRun('Watch', 'sleep 60');
    }

    public function test_a_signed_result_corrects_a_provisional_one_without_a_second_outcome(): void
    {
        $this->record(RunLogicalResult::Unknown, RunResultSource::Provisional);
        $this->record(RunLogicalResult::Succeeded, RunResultSource::Signed);

        $outcome = $this->run->refresh()->outcome->get();
        $this->assertSame(RunLogicalResult::Succeeded, $outcome->result);
        $this->assertSame(1, $this->run->outcomes()->count());
    }

    public function test_provisional_evidence_after_a_result_changes_nothing(): void
    {
        $this->record(RunLogicalResult::Failed, RunResultSource::Signed);
        $this->record(RunLogicalResult::Unknown, RunResultSource::Provisional);

        $this->assertSame(RunLogicalResult::Failed, $this->run->refresh()->outcome->get()->result);
        $this->assertSame(0, $this->run->runResultConflicts()->count());
    }

    public function test_a_second_result_that_disagrees_is_kept_as_a_conflict(): void
    {
        $this->record(RunLogicalResult::Succeeded, RunResultSource::Signed);
        $this->record(RunLogicalResult::Failed, RunResultSource::Journal);
        $this->record(RunLogicalResult::Succeeded, RunResultSource::Journal);

        $this->assertSame(RunLogicalResult::Succeeded, $this->run->refresh()->outcome->get()->result);
        $this->assertSame(1, $this->run->runResultConflicts()->count());
    }

    private function record(RunLogicalResult $result, RunResultSource $source): void
    {
        $this->journal->asSystem(new RecordRunOutcomeCommand($this->run->id, $result, $source));
    }
}
