<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use Domain\Plans\Commands\RecordPlanProgress\RecordPlanProgressCommand;
use Domain\Plans\Dtos\PlanProgress;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A plan keeps the task counts it is given.
 */
#[TestsCommand(RecordPlanProgressCommand::class)]
final class RecordPlanProgressTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = ['plans', 'projects', 'users', 'number_groups', 'shell_receipts'];

    public function test_the_plan_keeps_its_counts(): void
    {
        $this->journal->owner();
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('plan');
        $progress = new PlanProgress(finished: 1, cancelled: 0, blocked: 0, started: 2, total: 4);

        $this->journal->asSystem(new RecordPlanProgressCommand($plan->id, $progress));

        $this->assertEquals($progress, $plan->refresh()->progress);
    }
}
