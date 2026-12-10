<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Access\Models\User;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * A user or agent makes a plan: it is planned at its first revision with its brief, type and creator; a title and
 * brief at their limits are kept; a plan is of its project, and its phase takes the same.
 */
#[TestsCommand(CreatePlanCommand::class)]
final class CreatePlanTest extends TestCase
{
    use RefreshHookDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->owner();
    }

    public function test_a_plan_is_planned_at_its_first_revision_with_its_brief_type_and_creator(): void
    {
        $brief = 'Ship version 6.';
        $planId = $this->journal->run(
            new CreatePlanCommand(title: 'Release', brief: $brief, type: PlanType::Build, projectId: $this->localId()),
        )->get();

        $plan = Plan::query()->findOrFail($planId->id);

        $this->assertSame(
            [$brief, PlanType::Build, PlanStatus::Planned, 1],
            [$plan->brief, $plan->type, $plan->status, $plan->revision],
        );

        $this->assertSame(
            [User::storedType(), $this->journal->ownerUser()->id],
            [$plan->creator_type, $plan->creator_id],
        );
    }

    public function test_a_title_and_brief_at_their_limits_are_kept(): void
    {
        $title = str_repeat('é', Plan::TITLE_CHARACTER_LIMIT);
        $brief = str_repeat('é', Plan::BRIEF_CHARACTER_LIMIT);

        $planId = $this->journal->run(
            new CreatePlanCommand(title: $title, brief: $brief, type: PlanType::Build, projectId: $this->localId()),
        )->get();

        $this->assertSame($title, Plan::query()->findOrFail($planId->id)->title);
    }

    public function test_a_plan_belongs_to_its_project_and_its_phase_takes_the_same(): void
    {
        $this->journal->project('Shop');
        $shop = $this->journal->projectCalled('Shop')->id;

        $plan = Plan::query()->findOrFail(
            $this->journal->run(
                new CreatePlanCommand(title: 'Stock', brief: 'Fill the shelves.', type: PlanType::Build, projectId: $shop),
            )->get()->id,
        );

        $phase = Phase::create($plan, 'First');

        $this->assertSame([$shop, $shop], [$plan->project_id, $phase->project_id]);
    }

    private function localId(): string
    {
        return TestProjectFactory::local()->id;
    }
}
