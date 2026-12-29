<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Migrations;

use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Models\Plan;
use Domain\Plans\Resources\PlanResource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(
    'domain/Plans/database/migrations/2027_03_01_100000_keep_the_chat_a_plan_was_created_in.php',
)]
final class KeepPlanCreationChatTest extends EngineTestCase
{
    use SeedsAssignments;

    #[WritesRecords('the plans table as it was before the upgrade')]
    public function test_an_upgrade_keeps_existing_plans_without_inventing_a_creation_chat(): void
    {
        $user = $this->actor();
        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap')));
        [$main, $parent] = $this->assignedFamily();
        $child = $this->childOf($parent);
        $command = new CreatePlanCommand(CreatePlanData::new(title: 'A deep plan'));
        $childPlan = $this->asActor($child, fn (): PlanResource => $this->dispatch($command));
        $path = 'domain/Plans/database/migrations/2027_03_01_100000_keep_the_chat_a_plan_was_created_in.php';
        $migration = require base_path($path);
        $migration->down();

        $migration->up();

        $kept = Plan::query()->whereKey($plan->id)->sole();
        $this->assertSame($plan->title, $kept->title);
        $this->assertTrue($kept->created_in_inbox_id->isEmpty());
        $this->assertSame($user->actorId(), $kept->main_actor_id);
        $this->assertSame($main->actorId(), Plan::query()->whereKey($childPlan->id)->sole()->main_actor_id);
    }
}
