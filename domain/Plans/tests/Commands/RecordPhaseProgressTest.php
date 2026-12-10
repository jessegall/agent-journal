<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\RecordPhaseProgress\RecordPhaseProgressCommand;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Models\Phase;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A phase keeps the task counts it is given.
 */
#[TestsCommand(RecordPhaseProgressCommand::class)]
final class RecordPhaseProgressTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['plans', 'phases', 'projects', 'users', 'number_groups', 'shell_receipts'];

    public function test_the_phase_keeps_its_counts(): void
    {
        $this->journal->owner();
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('plan');
        $phase = Phase::create($plan, 'Work');
        $progress = new PlanProgress(finished: 0, cancelled: 1, blocked: 1, started: 0, total: 3);

        $this->journal->asSystem(new RecordPhaseProgressCommand($phase->id, $progress));

        $this->assertEquals($progress, $phase->refresh()->progress);
    }
}
