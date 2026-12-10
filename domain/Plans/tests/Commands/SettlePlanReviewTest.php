<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Commands\SettlePlanReview\SettlePlanReviewCommand;
use Domain\Plans\Enums\PlanReviewStatus;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * Settling the review of a plan under review makes the plan planned again, whatever the decision.
 */
#[TestsCommand(SettlePlanReviewCommand::class)]
final class SettlePlanReviewTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [
        'users',
        'plans',
        'phases',
        'phase_tasks',
        'plan_review_editions',
        'tasks',
        'shell_receipts',
        'number_groups',
    ];

    public function test_a_settled_review_leaves_the_plan_planned(): void
    {
        $this->journal->owner();
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('Write', 'Write the page.');
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release', title: 'Build the release page')
            ->withPlan('Release', fn (TestPlan $plan) => $plan
                ->addPhase('Writing')->withPhase('Writing', fn (TestPhase $phase) => $phase
                ->withTasks($task->assignmentIdentity())))
            ->planCalled('Release');
        $reviewer = ActorReference::ofClass(User::class, $this->journal->ownerUser()->id);
        $this->journal->run(new RequestPlanReviewCommand($plan->id, [$reviewer]));
        $edition = PlanReviewEdition::query()->where('plan_id', $plan->id)->sole();

        $this->journal->asSystem(new SettlePlanReviewCommand($plan->id, $edition->id, PlanReviewStatus::Approved));

        $this->assertSame(PlanStatus::Planned, Plan::query()->whereKey($plan->id)->sole()->status);
    }
}
