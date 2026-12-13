<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Listeners;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Listeners\DockPlan;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\InboxSubject;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\PlansApi;

#[Tests(DockPlan::class)]
final class DockPlanTest extends EngineTestCase
{
    use SeedsDockItems;

    public function test_a_started_plan_shows_in_the_chat_of_its_agent_and_a_rename_elsewhere_docks_nothing(): void
    {
        $firstChatId = $this->workingChat();

        $planId = $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Dock',
            'brief' => 'Cards.',
        ]))->id;

        $this->domain(PlansApi::class)->update($planId, UpdatePlanData::from(['status' => PlanStatus::Started]));

        $secondChatId = $this->dockChat();

        $this->workInRun($this->current()->actor(), InboxSubject::of($secondChatId));
        $this->domain(PlansApi::class)->update($planId, UpdatePlanData::from(['title' => 'Floating dock']));

        $this->assertSame(1, DockItem::query()->openIn($firstChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }
}
