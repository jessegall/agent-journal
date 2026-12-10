<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Access\Models\User;
use App\Actors\ActorReference;
use Domain\Plans\Commands\ApprovePlanReview\ApprovePlanReviewCommand;
use Domain\Plans\Commands\MarkApprovalHistorical\MarkApprovalHistoricalCommand;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
use Domain\Plans\Models\PlanReviewEdition;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;

/**
 * A plan that changed after its approval keeps that approval only as history; a plan with none changes nothing.
 */
#[TestsCommand(MarkApprovalHistoricalCommand::class)]
final class MarkApprovalHistoricalTest extends TestCase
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

    public function test_the_current_approval_becomes_historical(): void
    {
        $this->journal->owner();
        $task = $this->journal->fixtures(TaskFixtureBuilder::class)->createTask('Write', 'Write the page.');
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release', title: 'Build the release page')
            ->withPlan('Release', fn (TestPlan $built) => $built
                ->addPhase('Writing')->withPhase('Writing', fn (TestPhase $phase) => $phase
                ->withTasks($task->assignmentIdentity())))
            ->planCalled('Release');
        $owner = ActorReference::ofClass(User::class, $this->journal->ownerUser()->id);
        $this->journal->run(new RequestPlanReviewCommand($plan->id, [$owner]));
        $key = (string) Str::uuid();
        $approvalId = $this->journal->run(new ApprovePlanReviewCommand($plan->id, 1, $key), $key)->get()->id;

        $this->journal->asSystem(new MarkApprovalHistoricalCommand($plan->id));

        $this->assertTrue(PlanReviewEdition::query()->whereKey($approvalId)->sole()->is_historical);
    }

    public function test_a_plan_with_no_approval_changes_nothing(): void
    {
        $this->journal->owner();
        $plan = $this->journal->fixtures(PlanFixtureBuilder::class)->createPlan('plan');

        $this->journal->asSystem(new MarkApprovalHistoricalCommand($plan->id));

        $this->assertSame(0, PlanReviewEdition::query()->count());
    }
}
