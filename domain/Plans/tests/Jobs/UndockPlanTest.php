<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Jobs\UndockPlan;
use Domain\Plans\PlansApi;

#[Tests(UndockPlan::class)]
final class UndockPlanTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_plan_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $plans = $this->domain(PlansApi::class);

        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(status: PlanStatus::Started)));

        $this->dispatch(new DeletePlanCommand($planId));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
