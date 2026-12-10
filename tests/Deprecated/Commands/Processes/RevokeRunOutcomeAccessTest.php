<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Processes;

use App\Deprecated\Notifications\Models\NotificationReceipt;
use App\Deprecated\Notifications\Models\NotificationScope;
use App\Deprecated\Processes\Commands\RecordRunEvents\RecordRunEventsCommand;
use App\Deprecated\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;
use App\Deprecated\Processes\Dtos\RunEventBatch;
use App\Deprecated\Processes\Enums\RunEventType;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestRunAdmissionFactory;
use Tests\Deprecated\TestCase;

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
        $run->consumeFor('runner-key', (string) config('app.key'));
        $failedEnd = ['sequence' => 1, 'type' => RunEventType::RunFinished->value, 'code' => 1];
        $finished = RunEventBatch::from(['events' => [$failedEnd]]);
        $this->journal->runAs('Atlas', new RecordRunEventsCommand($run->id, $finished));

        $canOpenFullRun = ProcessRunResolver::isFullyReadable($run->id)->resolve();
        $summary = $run->refresh()->outcomeSummary($canOpenFullRun)->get();

        $this->assertSame(self::FAILED_LABEL, $summary->label);
        $this->assertSame(substr($run->attempt_id, -8), $summary->attemptReference);
        $this->assertTrue($summary->canOpenFullRun);
        $this->assertSame(2, NotificationReceipt::query()->count());

        $this->journal->runAs('Atlas', new RevokeRunOutcomeAccessCommand($run->id));
        $this->journal->actAs('Kim');

        $this->assertFalse($run->refresh()->hasOutcomeFor($kim));
        $actual = NotificationScope::query()->where('recipient_id', $kim->id)->sole()->unread_count;
        $this->assertSame(
            0,
            $actual,
        );
    }
}
