<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Jobs\ClosePlanDock;
use Domain\Plans\PlansApi;

#[Tests(ClosePlanDock::class)]
final class ClosePlanDockTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_deleted_plan_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $plans = $this->domain(PlansApi::class);

        $planId = $plans->create(CreatePlanData::from([
            'title' => 'Dock',
            'brief' => 'Cards.',
        ]))->id;

        $plans->update($planId, UpdatePlanData::from(['status' => PlanStatus::Started]));

        $plans->delete($planId);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
