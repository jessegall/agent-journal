<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\ReadSubagentResult\ReadSubagentResultCommand;
use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Resources\SubagentResultData;
use App\Agents\Enums\SubagentOriginType;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Models\SubagentOrigin;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A parent reads its job's result: pending while the job runs and not acknowledged, the report's words once the child
 * reported, the reason when it ended without one; only an ended result is acknowledged, and another agent is refused.
 */
#[TestsCommand(ReadSubagentResultCommand::class)]
final class ReadSubagentResultTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    private const string REPORT = 'The code reads as described.';

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
    }

    public function test_an_open_job_reads_as_pending_and_is_not_acknowledged(): void
    {
        $job = $this->journal->jobOf('Reader');

        $result = $this->read($job->id);

        $this->assertEquals(SubagentResultData::pending($job->id), $result);
        $this->assertNull($this->journal->jobOf('Reader')->acknowledged_at);
    }

    public function test_a_reported_job_gives_its_report_and_counts_as_delivered(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));

        $result = $this->read($job->id);

        $this->assertSame(
            [SubagentOutcomeType::Reported->value, self::REPORT],
            [$result->outcome, $result->reportBody],
        );
        $this->assertNotNull($this->journal->jobOf('Reader')->acknowledged_at);
        $this->assertTrue(SubagentOrigin::findWithKey(SubagentOriginType::Outcome->keyFor($job->id))?->isDelivered());
    }

    public function test_a_stopped_job_gives_its_reason(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Lead', new StopSubagentCommand($job->id));

        $result = $this->read($job->id);

        $this->assertSame([SubagentOutcomeType::Cancelled->value, null], [$result->outcome, $result->reportBody]);
        $this->assertSame($this->journal->jobOf('Reader')->reason, $result->reason);
    }

    public function test_another_agent_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->expectExceptionObject(SubagentMessageRefused::notYourJob($job->id));

        $this->journal->runAs('Reader', new ReadSubagentResultCommand($job->id));
    }

    private function read(string $jobId): SubagentResultData
    {
        return $this->journal->runAs('Lead', new ReadSubagentResultCommand($jobId));
    }
}
