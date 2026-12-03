<?php

declare(strict_types=1);

namespace Tests\Reads\Agents;

use App\Agents\Data\SubagentJobInput;
use App\Agents\Resources\AgentToolCallRowData;
use App\Http\Loaders\Agents\SubagentActivityLoader;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\TestCase;

/**
 * A job's activity lists the tool calls its child made while the job ran, newest first.
 */
#[TestsRead(SubagentActivityLoader::class)]
final class SubagentActivityLoaderTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_the_childs_calls_during_the_job_are_listed(): void
    {
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.');
        $this->journal->mcpTool($this->journal->testStartCalled('Reader'), 'projects_list', []);
        $this->journal->actAs('Owner');

        $activity = $this->app->make(SubagentActivityLoader::class)(SubagentJobInput::validateAndCreate([
            'rootId' => $this->journal->agentCalled('Lead')->id,
            'jobId' => $this->journal->jobOf('Reader')->id,
        ]));

        $tools = array_map(fn (AgentToolCallRowData $call) => $call->tool, $activity->calls);

        $this->assertSame(['projects_list'], $tools);
    }
}
