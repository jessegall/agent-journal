<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Processes\Commands\AssessPartOutput\AssessPartOutputCommand;
use App\Processes\Commands\ReplayResult\ReplayResultCommand;
use App\Processes\Data\PartKey;
use App\Processes\Enums\RunMode;
use App\Processes\Exceptions\ReplayRefused;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ResultReceipt;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Processes\StartsWithApprovedAcmePair;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A replay of an ended part appends a linked assessment and runs nothing again; an evidence run and an unended part
 * are not replayed.
 */
#[TestsCommand(ReplayResultCommand::class)]
final class ReplayResultTest extends TestCase
{
    use RefreshHookDatabase;
    use StartsWithApprovedAcmePair;

    public function test_a_replay_appends_a_linked_assessment_and_runs_nothing_again(): void
    {
        $part = $this->normalRun(0, self::PASSED_OUTPUT);
        $first = $this->journal->actAsAgentIds(
            $this->start->agent->id,
            $this->start->session->id,
        )->runUnkeyed(new AssessPartOutputCommand($part->id));
        $runs = ProcessRun::query()->withoutGlobalScopes()->count();

        $second = $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ReplayResultCommand($part->id));

        $assessments = OutputAssessment::query()
            ->where('part_run_id', $part->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $this->assertSame($assessments[0]->id, $assessments[1]->replaces_assessment_id);
        $this->assertSame($second, ResultReceipt::query()->findOrFail($first)->superseded_by_id);
        $this->assertSame($runs, ProcessRun::query()->withoutGlobalScopes()->count());
        $this->assertSame(1, PartRun::query()->where('process_run_id', $part->process_run_id)->count());
    }

    public function test_an_evidence_run_and_an_unended_part_are_not_replayed(): void
    {
        $evidence = $this->normalRun(0, self::PASSED_OUTPUT, RunMode::Evidence);
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ReplayResultCommand($evidence->id)),
            ReplayRefused::class,
        );

        $running = PartRun::create(
            ProcessRun::query()->withoutGlobalScopes()->findOrFail($evidence->process_run_id),
            new PartKey(2, 1, 'acme verify'),
        );
        $this->assertThrows(
            fn () => $this->journal->actAsUserId(TestIds::of(7))->runUnkeyed(new ReplayResultCommand($running->id)),
            ReplayRefused::class,
        );
    }
}
