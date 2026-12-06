<?php

declare(strict_types=1);

namespace Tests\Commands\Processes;

use App\Notifications\Models\NotificationReceipt;
use App\Notifications\Models\NotificationScope;
use App\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunResultSource;
use App\Processes\Events\RunOutcomeRecorded;
use App\Processes\Listeners\NotifyRunOutcome;
use App\Processes\Models\ProcessRun;
use App\Processes\Repositories\Support\RunOutcomeSummaryReader;
use App\Processes\RunOutcomeRecorder;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestRunAdmissionFactory;
use Tests\TestCase;

/**
 * An entitled user reads only a run's safe summary, and nothing more once the entitlement is revoked.
 */
#[TestsCommand(RevokeRunOutcomeAccessCommand::class)]
final class RevokeRunOutcomeAccessTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FAILED_LABEL = 'Run failed';

    public function test_an_entitled_user_reads_only_the_safe_summary_until_the_entitlement_is_revoked(): void
    {
        $this->journal->owner('Kim')->agent('Atlas');
        $atlas = $this->journal->actorCalled('Atlas');
        $kim = $this->journal->actorCalled('Kim');
        $run = ProcessRun::create($atlas, TestRunAdmissionFactory::of(outcomeUserId: $kim->id));
        $this->app->make(RunOutcomeRecorder::class)->record($run, RunLogicalResult::Failed, RunResultSource::Signed);
        $this->app->make(NotifyRunOutcome::class)
            ->handle(new RunOutcomeRecorded($run->id, $run->attempt_id, RunLogicalResult::Failed, false, 1));

        $summary = $this->app->make(RunOutcomeSummaryReader::class)->summaryOf($run->id)->get();

        $this->assertSame(self::FAILED_LABEL, $summary->label);
        $this->assertSame(substr($run->attempt_id, -8), $summary->attemptReference);
        $this->assertTrue($summary->canOpenFullRun);
        $this->assertSame(2, NotificationReceipt::query()->count());

        $this->journal->runAs('Atlas', new RevokeRunOutcomeAccessCommand($run->id));
        $this->journal->actAs('Kim');

        $this->assertFalse($run->refresh()->hasOutcomeFor($kim));
        $this->assertSame(
            0,
            NotificationScope::query()->where('recipient_id', $kim->id)->sole()->unread_count,
        );
    }
}
