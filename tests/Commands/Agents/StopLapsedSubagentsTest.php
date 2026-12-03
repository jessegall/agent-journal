<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\StopLapsedSubagents\StopLapsedSubagentsCommand;
use App\Agents\Commands\StopLapsedSubagents\StopLapsedSubagentsHandler;
use App\Agents\Data\AdmittedSubagentPolicy;
use App\Agents\Data\SubagentOutcome;
use App\Agents\Enums\SubagentOutcomeType;
use App\Agents\Models\Agent;
use App\Agents\Models\SubagentAssignment;
use App\Agents\Models\SubagentJob;
use App\Bus\Enums\CommandEntry;
use App\Console\Commands\StopLapsedSubagentsConsoleCommand;
use App\Profiles\Data\DelegationPolicy;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A child whose parent's session went quiet past the lease ends as failed; a child whose parent still gives signs of
 * life goes on, and an ended job is left alone.
 */
#[TestsCommand(StopLapsedSubagentsCommand::class)]
final class StopLapsedSubagentsTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->journal->owner();
    }

    public function test_a_child_of_a_quiet_parent_ends_as_failed_and_one_of_a_living_parent_goes_on(): void
    {
        $job = $this->jobOfNewParent('Main');
        $this->travel(StopLapsedSubagentsHandler::LEASE_SECONDS + 1)->seconds();
        $living = $this->jobOfNewParent('Other');

        $stopped = $this->stopLapsed();

        $this->assertSame(1, $stopped);
        $this->assertSame(SubagentOutcomeType::Failed, $job->refresh()->outcome);
        $this->assertFalse($living->refresh()->isSettled());
    }

    public function test_a_job_that_already_ended_is_left_alone(): void
    {
        $job = $this->jobOfNewParent('Main');
        $job->settle(SubagentOutcome::reported('report-1'), CarbonImmutable::now());
        $this->travel(StopLapsedSubagentsHandler::LEASE_SECONDS + 1)->seconds();

        $this->assertSame([0, SubagentOutcomeType::Reported], [$this->stopLapsed(), $job->refresh()->outcome]);
    }

    private function stopLapsed(): int
    {
        return $this->journal->runAsJournal(
            CommandEntry::HostControl,
            StopLapsedSubagentsConsoleCommand::TRUSTED_ENTRY,
            new StopLapsedSubagentsCommand(),
        );
    }

    private function jobOfNewParent(string $name): SubagentJob
    {
        $parent = $this->journal->createAgent($name);
        $child = $this->journal->createAgent("{$name} child");
        $assignment = SubagentAssignment::create(
            ActorReference::ofClass(Agent::class, $parent->id),
            $parent,
            "message-{$name}",
            CarbonImmutable::now()->addHour(),
        );
        $session = $parent->latestSession()->sole();

        return SubagentJob::create(
            $assignment,
            $session,
            $child,
            "inbox-{$name}",
            "brief-{$name}",
            new AdmittedSubagentPolicy('agent', 1, $session->account_id, 'claude', 'haiku', 'low', new DelegationPolicy()),
            CarbonImmutable::now()->addHour(),
        );
    }
}
