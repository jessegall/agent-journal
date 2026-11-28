<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Access\Contracts\JournalAdmission;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Exceptions\HostUpgradeRefused;
use App\Hosts\Protocol\HostInstructionType;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Problems\Problem;
use App\Problems\Commands\FixProblem\FixProblemCommand;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemPreferences;
use App\Problems\ProblemRepairQueue;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemSubject;
use App\Problems\Values\ProblemVersion;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\Hosts\TestEnrolledHost;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A queued repair is claimed once: it places one signed upgrade on the idle host and the problem shows Fixing; the
 * same key again, an ignore made since, or a busy host places none and leaves the problem as it should be, and one
 * refused claim does not stop the next (stories 'An owner fixes an eligible out-of-date host', 'An owner clicks Fix
 * twice', 'A problem changes between Fix all and claim', 'An owner opens Problems after a worker restart').
 */
#[TestsCommand(FixProblemCommand::class)]
final class FixProblemTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->runsRelease('Mac', '6.1.4');
    }

    public function test_a_claim_places_one_signed_upgrade_and_the_problem_shows_fixing(): void
    {
        $queued = $this->queue('Mac');
        $key = (string) $queued->queuedIntent()?->key;

        $this->journal->asSystem(new FixProblemCommand($queued->id, $key));

        $problem = Problem::query()->findOrFail($queued->id);
        $instructions = $this->journal->hostInstructionsOn('Mac');
        $this->assertSame(
            [ProblemStatus::Queued, ProblemRepairTrigger::Automatic],
            [$queued->status, $queued->queued_trigger],
        );
        $this->assertSame(
            [ProblemStatus::Fixing, 1, HostInstructionType::Upgrade, $instructions[0]->id, $key, self::RELEASE],
            [
                $problem->status,
                count($instructions),
                $instructions[0]->type,
                $problem->repair_instruction_id,
                $problem->attempt_id,
                $problem->repair_release,
            ],
        );
    }

    public function test_the_same_key_again_places_nothing_more(): void
    {
        $queued = $this->queue('Mac');
        $key = (string) $queued->queuedIntent()?->key;

        $this->journal->asSystem(new FixProblemCommand($queued->id, $key));
        $this->journal->asSystem(new FixProblemCommand($queued->id, $key));

        $this->assertCount(1, $this->journal->hostInstructionsOn('Mac'));
        $this->assertSame(ProblemStatus::Fixing, Problem::query()->findOrFail($queued->id)->status);
    }

    public function test_an_ignore_made_since_the_queue_releases_it_and_places_nothing(): void
    {
        $queued = $this->queue('Mac');
        $owner = $this->app->make(JournalAdmission::class)->owner();
        $this->app->make(ProblemPreferences::class)->ignore($owner, new ProblemVersion($queued->id, $queued->version));

        $this->journal->asSystem(new FixProblemCommand($queued->id, (string) $queued->queuedIntent()?->key));

        $this->assertSame(ProblemStatus::Open, Problem::query()->findOrFail($queued->id)->status);
        $this->assertSame([], $this->journal->hostInstructionsOn('Mac'));
    }

    public function test_a_host_that_became_busy_refuses_the_claim_and_writes_nothing(): void
    {
        $queued = $this->queue('Mac');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell'));

        $claim = new FixProblemCommand($queued->id, (string) $queued->queuedIntent()?->key);

        $this->journal->assertRefused(HostUpgradeRefused::class, fn () => $this->journal->asSystem($claim));
        $this->assertSame(ProblemStatus::Queued, Problem::query()->findOrFail($queued->id)->status);
    }

    public function test_a_refused_claim_is_released_with_its_reason_and_the_next_claim_goes_on(): void
    {
        $this->journal->enrollHost('Box', [base_path()]);
        $this->runsRelease('Box', '6.1.4');
        $busy = $this->queue('Mac');
        $idle = $this->queue('Box');
        $this->journal->host('Mac', fn (TestEnrolledHost $mac) => $mac->openProcess('shell'));

        $this->app->make(ProblemRepairQueue::class)->claimQueued();

        $released = Problem::query()->findOrFail($busy->id);
        $this->assertSame(ProblemStatus::Open, $released->status);
        $this->assertNotNull($released->repair_failure);
        $this->assertFalse($released->canFixAutomatically());
        $this->assertSame(ProblemStatus::Fixing, Problem::query()->findOrFail($idle->id)->status);
        $this->assertCount(1, $this->journal->hostInstructionsOn('Box'));
    }

    private function runsRelease(string $host, string $release): void
    {
        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $this->journal->hostCalled($host)->hostId,
            HostInventoryPayload::from([
                'protocol' => 1,
                'release' => $release,
                'capabilities' => [],
                'processes' => [],
            ]),
        ));
    }

    private function queue(string $host): Problem
    {
        $subject = new ProblemSubject(ProblemType::HostRelease, $this->journal->hostCalled($host)->hostId);
        $snapshot = InstallationProblemSnapshot::unavailable();
        $scan = ProblemScanContext::at(CarbonImmutable::now(), self::RELEASE, $snapshot);

        $this->journal->asSystem(new ReconcileProblemCommand($subject, $scan));

        return Problem::query()->activeFor($subject)->firstOrFail();
    }
}
