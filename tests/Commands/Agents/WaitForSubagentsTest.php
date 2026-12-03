<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Commands\WaitForSubagents\WaitForSubagentsCommand;
use App\Agents\Data\SubagentResultsData;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Exceptions\SubagentMessageRefused;
use App\Agents\Resources\SubagentResultData;
use App\Profiles\Data\DelegationPolicy;
use App\Profiles\Data\ProfileBase;
use App\States\StartPayloads\SubagentWaitStart;
use App\States\StateBuilder;
use App\States\SubagentWaitState;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\Assertions\StateAssert;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Seeding\StateHandle;
use Tests\TestCase;

/**
 * A parent waits on its jobs: each result comes back in the order asked, a still-running job holds the parent from
 * stopping until it ends, jobs that all ended hold nothing, and another parent's job is refused.
 */
#[TestsCommand(WaitForSubagentsCommand::class)]
final class WaitForSubagentsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['read-only-helper']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead))->installInboxes()->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Reader', 'Read the code.')
            ->delegatedJob('Lead', 'Checker', 'Check the tests.');
    }

    public function test_the_results_come_back_in_order_and_a_running_job_holds_the_parent(): void
    {
        $reader = $this->journal->jobOf('Reader');
        $checker = $this->journal->jobOf('Checker');
        $this->journal->runAs('Lead', new StopSubagentCommand($checker->id));

        $results = $this->wait([$checker->id, $reader->id]);

        $this->assertSame(
            [SubagentOutcomeType::Cancelled->value, SubagentResultData::PENDING],
            array_map(fn (SubagentResultData $result) => $result->outcome, $results->results),
        );
        $this->journal->stateOn('Lead', $this->waitOn([$reader->id]), fn (StateHandle $wait) => $wait
            ->tick(fn (StateAssert $state) => $state->isLive()));
    }

    public function test_a_job_of_another_parent_is_refused(): void
    {
        $job = $this->journal->jobOf('Reader');
        $this->expectExceptionObject(SubagentMessageRefused::notYourJob($job->id));

        $this->journal->runAs('Reader', new WaitForSubagentsCommand([$job->id]));
    }

    /**
     * @param  list<string>  $jobIds
     */
    private function wait(array $jobIds): SubagentResultsData
    {
        return $this->journal->runAs('Lead', new WaitForSubagentsCommand($jobIds));
    }

    /**
     * @param  list<string>  $jobIds
     */
    private function waitOn(array $jobIds): SubagentWaitState
    {
        return $this->app->make(StateBuilder::class)->makeAs(
            SubagentWaitState::class,
            new SubagentWaitStart($this->journal->agentCalled('Lead')->id, $jobIds),
        );
    }
}
