<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Hosts\Commands\MarkFailedUpgrades\MarkFailedUpgradesCommand;
use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\HostRefusal;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Listeners\Problems\SettleProblemUpgrade;
use App\Models\Hosts\HostInstruction;
use App\Models\Problems\Problem;
use App\Problems\Commands\FixProblem\FixProblemCommand;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemSubject;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Hosts\TestHostInstruction;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A repair is settled by the facts of its own instruction, in their own transaction: the inventory naming its release
 * fixes it, a refusal or a confirmation that never came opens it again with a safe cause, and another release settles
 * nothing (stories 'A host refuses an upgrade', 'An upgrade is acknowledged before inventory changes', 'A host
 * confirms A after B becomes the published release').
 */
#[TestsMachinery(SettleProblemUpgrade::class)]
final class SettleProblemUpgradeTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $start = CarbonImmutable::parse('2026-11-28 15:00:00');
        $this->journal->travelTo($start)->useServerClockAt($start);
        $this->journal->owner()->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->runsRelease('6.1.4');
    }

    public function test_the_inventory_naming_its_release_fixes_the_problem(): void
    {
        $problem = $this->fixing();

        $this->runsRelease(self::RELEASE);

        $fixed = Problem::query()->findOrFail($problem->id);
        $this->assertSame(
            [ProblemStatus::Fixed, null, 'The host reported release 6.2.0.'],
            [$fixed->status, $fixed->active_key, $fixed->closed_reason],
        );
    }

    public function test_an_acknowledged_upgrade_stays_fixing_until_the_inventory_changes(): void
    {
        $problem = $this->fixing();

        $this->journal->hostInstruction($this->instruction(), fn (TestHostInstruction $instruction) => $instruction
            ->answerWith(['release' => self::RELEASE]));

        $this->assertSame(ProblemStatus::Fixing, Problem::query()->findOrFail($problem->id)->status);
    }

    public function test_a_refusal_opens_the_problem_again_with_a_safe_cause(): void
    {
        $problem = $this->fixing();

        $this->journal->hostInstruction($this->instruction(), fn (TestHostInstruction $instruction) => $instruction
            ->refuse(HostRefusal::Fenced));

        $failed = Problem::query()->findOrFail($problem->id);
        $this->assertSame(ProblemStatus::Open, $failed->status);
        $this->assertStringContainsString('6.2.0', (string) $failed->repair_failure);
        $this->assertFalse($failed->canFixAutomatically());
    }

    public function test_a_confirmation_that_never_came_opens_it_again(): void
    {
        $problem = $this->fixing();
        $this->journal->hostInstruction($this->instruction(), fn (TestHostInstruction $instruction) => $instruction
            ->answerWith(['release' => self::RELEASE]));

        $later = CarbonImmutable::parse('2026-11-28 15:10:00');
        $this->journal->travelTo($later)->useServerClockAt($later);
        $this->journal->asSystem(new MarkFailedUpgradesCommand());

        $this->assertSame(ProblemStatus::Open, Problem::query()->findOrFail($problem->id)->status);
    }

    public function test_another_release_settles_nothing(): void
    {
        $problem = $this->fixing();

        $this->runsRelease('6.1.9');

        $this->assertSame(ProblemStatus::Fixing, Problem::query()->findOrFail($problem->id)->status);
    }

    private function fixing(): Problem
    {
        $subject = new ProblemSubject(ProblemType::HostRelease, $this->hostId());
        $snapshot = InstallationProblemSnapshot::unavailable();
        $scan = ProblemScanContext::at(CarbonImmutable::now(), self::RELEASE, $snapshot);
        $this->journal->asSystem(new ReconcileProblemCommand($subject, $scan));
        $queued = Problem::query()->activeFor($subject)->firstOrFail();

        $this->journal->asSystem(new FixProblemCommand($queued->id, (string) $queued->queuedIntent()?->key));

        return Problem::query()->findOrFail($queued->id);
    }

    private function instruction(): HostInstruction
    {
        return $this->journal->hostInstructionsOn('Mac')[0];
    }

    private function runsRelease(string $release): void
    {
        $this->journal->asSystem(new NotifyHostInventoryCommand($this->hostId(), HostInventoryPayload::from([
            'protocol' => 1,
            'release' => $release,
            'capabilities' => [],
            'processes' => [],
        ])));
    }

    private function hostId(): string
    {
        return $this->journal->hostCalled('Mac')->hostId;
    }
}
