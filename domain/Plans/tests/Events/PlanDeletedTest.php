<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Events;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Events\PlanDeleted;
use Domain\Plans\Tests\Support\StartsPlans;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlanDeleted::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class PlanDeletedTest extends EngineTestCase
{
    use SeedsDockItems;
    use StartsPlans;

    public function test_a_deleted_plan_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();

        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $this->startPlan($planId);

        $this->dispatch(new DeletePlanCommand($planId));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
