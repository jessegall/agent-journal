<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\EndNestedSubagents\EndNestedSubagentsCommand;
use App\Agents\Commands\StopSubagent\StopSubagentCommand;
use App\Agents\Enums\SubagentOutcomeType;
use App\Bus\Enums\CommandEntry;
use App\Values\DelegationPolicy;
use App\Values\ProfileBase;
use Tests\Fixtures\Profiles\TestProposals;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The jobs delegated under a job end with it, deepest first: running the drain on a job ends its nested jobs as
 * cancelled, and stopping a job drains its subtree by itself.
 */
#[TestsCommand(EndNestedSubagentsCommand::class)]
final class EndNestedSubagentsTest extends TestCase
{
    use CommitsHookRows;

    private const array TABLES = ['agent_stacks', 'command_receipts'];

    protected function setUp(): void
    {
        parent::setUp();

        config(['journal.agents.nested_delegation' => true]);
        $lead = TestProposals::profile('lead', ProfileBase::agent(), delegation: new DelegationPolicy(['nester']));
        $nester = TestProposals::profile('nester', ProfileBase::agent(), delegation: new DelegationPolicy(['agent']));
        $this->journal->owner()->activatedProfile(TestProposals::of($lead, $nester))->installInboxes()
            ->agent('Lead', 'lead')
            ->delegatedJob('Lead', 'Planner', 'Plan the change.', 'nester')
            ->delegatedJob('Planner', 'Reader', 'Read the code.');
    }

    public function test_the_nested_jobs_of_a_job_end_as_cancelled_and_the_job_stays_open(): void
    {
        $planner = $this->journal->jobOf('Planner');

        $ended = $this->journal->runAsJournal(
            CommandEntry::DriverWorker,
            'subagent drain',
            new EndNestedSubagentsCommand($planner->id),
        );

        $this->assertSame(1, $ended);
        $this->assertSame(SubagentOutcomeType::Cancelled, $this->journal->jobOf('Reader')->outcome);
        $this->assertNull($this->journal->jobOf('Planner')->outcome);
    }

    public function test_stopping_a_job_ends_the_jobs_delegated_under_it(): void
    {
        $this->journal->runAs('Lead', new StopSubagentCommand($this->journal->jobOf('Planner')->id));

        $this->assertSame(SubagentOutcomeType::Cancelled, $this->journal->jobOf('Reader')->outcome);
    }
}
