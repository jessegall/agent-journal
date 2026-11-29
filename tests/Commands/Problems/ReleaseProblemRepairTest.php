<?php

declare(strict_types=1);

namespace Tests\Commands\Problems;

use App\Hosts\Commands\NotifyHostInventory\NotifyHostInventoryCommand;
use App\Hosts\Protocol\Payloads\HostInventoryPayload;
use App\Models\Problems\Problem;
use App\Problems\Commands\ReconcileProblem\ReconcileProblemCommand;
use App\Problems\Commands\ReleaseProblemRepair\ReleaseProblemRepairCommand;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemType;
use App\Problems\ProblemScanContext;
use App\Problems\Values\InstallationProblemSnapshot;
use App\Problems\Values\ProblemSubject;
use Carbon\CarbonImmutable;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * A queued repair whose claim was refused opens its problem again with the safe reason, but only while that repair is
 * still the one queued.
 */
#[TestsCommand(ReleaseProblemRepairCommand::class)]
final class ReleaseProblemRepairTest extends TestCase
{
    use RefreshHookDatabase;

    private const string RELEASE = '6.2.0';

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner()->publishRelease(self::RELEASE)->enrollHost('Mac', [base_path()]);
        $this->journal->asSystem(new NotifyHostInventoryCommand(
            $this->journal->hostCalled('Mac')->hostId,
            HostInventoryPayload::from(['protocol' => 1, 'release' => '6.1.4', 'capabilities' => [], 'processes' => []]),
        ));
    }

    /**
     * The host's outdated release, found by a scan, queued for the journal's own repair.
     */
    private function queuedProblem(): Problem
    {
        $subject = new ProblemSubject(ProblemType::HostRelease, $this->journal->hostCalled('Mac')->hostId);
        $scan = ProblemScanContext::at(CarbonImmutable::now(), self::RELEASE, InstallationProblemSnapshot::unavailable());
        $this->journal->asSystem(new ReconcileProblemCommand($subject, $scan));

        return Problem::query()->activeFor($subject)->firstOrFail();
    }

    public function test_the_queued_repair_is_released_with_its_reason_and_another_key_changes_nothing(): void
    {
        $queued = $this->queuedProblem();
        $key = (string) $queued->queuedIntent()?->key;

        $this->journal->asSystem(new ReleaseProblemRepairCommand($queued->id, 'another-key', 'The host refused it.'));
        $untouched = Problem::query()->findOrFail($queued->id);
        $this->journal->asSystem(new ReleaseProblemRepairCommand($queued->id, $key, 'The host refused it.'));
        $released = Problem::query()->findOrFail($queued->id);

        $this->assertSame(
            [ProblemStatus::Queued, ProblemStatus::Open, 'The host refused it.', null],
            [$untouched->status, $released->status, $released->repair_failure, $released->queuedIntent()],
        );
    }
}
