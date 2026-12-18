<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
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

        $planId = $plans->create(title: 'Dock', brief: new Some('Cards.'))->id;

        $plans->update($planId, status: PlanStatus::Started);

        $plans->delete($planId);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }
}
