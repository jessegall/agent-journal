<?php

declare(strict_types=1);

namespace Tests\Reads\Agents;

use App\Agents\Commands\SubmitSubagentReport\SubmitSubagentReportCommand;
use App\Agents\Data\SubagentDetailData;
use App\Agents\Data\SubagentJobInput;
use App\Agents\Data\SubagentMessageData;
use App\Agents\Enums\SubagentStatus;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Http\Loaders\Agents\SubagentDetailLoader;
use App\Values\DelegationPolicy;
use App\Values\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\TestCase;

/**
 * An opened job shows its brief first, then the report, how it ended and its times, with billing unavailable; a job of
 * another root's tree is refused.
 */
#[TestsRead(SubagentDetailLoader::class)]
final class SubagentDetailLoaderTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    private const string BRIEF = 'Read the code.';

    private const string REPORT = 'The code reads as described.';

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['agent']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()
            ->agent('Lead', 'lead')->delegatedJob('Lead', 'Reader', self::BRIEF)
            ->agent('Other', 'lead')->delegatedJob('Other', 'Stranger', self::BRIEF);
    }

    public function test_a_reported_job_shows_its_brief_then_its_report(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->journal->runAs('Reader', new SubmitSubagentReportCommand($job->id, self::REPORT));

        $detail = $this->open('Lead', $job->id);

        $this->assertSame(
            [self::BRIEF, self::REPORT],
            array_map(fn (SubagentMessageData $message) => $message->body, $detail->messages),
        );
        $this->assertSame([SubagentStatus::Reported, false], [$detail->summary->status, $detail->isBillingObserved]);
    }

    public function test_a_job_of_another_roots_tree_is_refused(): void
    {
        $job = $this->journal->jobOf('Stranger');
        $this->expectExceptionObject(SubagentReadRefused::outsideTree($job->id));

        $this->open('Lead', $job->id);
    }

    private function open(string $root, string $jobId): SubagentDetailData
    {
        $rootId = $this->journal->agentCalled($root)->id;
        $this->journal->actAs('Owner');

        return $this->app->make(SubagentDetailLoader::class)(SubagentJobInput::validateAndCreate([
            'rootId' => $rootId,
            'jobId' => $jobId,
        ]));
    }
}
