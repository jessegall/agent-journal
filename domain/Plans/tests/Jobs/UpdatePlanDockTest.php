<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Core\Agents\InboxSubject;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Jobs\UpdatePlanDock;
use Domain\Plans\PlansApi;

#[Tests(UpdatePlanDock::class)]
final class UpdatePlanDockTest extends EngineTestCase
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

    public function test_a_completed_plan_leaves_the_dock_also_when_pinned(): void
    {
        $inboxId = $this->workingChat();
        $planId = $this->startedPlan();
        $item = DockItem::query()->openIn($inboxId)->option()->get();

        $this->dispatch(new UpdateDockItemCommand($inboxId, $item->id, UpdateDockItemData::from([
            'version' => 1,
            'state' => [
                'isPinned' => true,
            ],
        ])));

        $this->domain(PlansApi::class)->update($planId, UpdatePlanData::from(['status' => PlanStatus::Completed]));

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_a_cancelled_plan_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $planId = $this->startedPlan();

        $this->domain(PlansApi::class)->update($planId, UpdatePlanData::from(['status' => PlanStatus::Cancelled]));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    /**
     * A plan of the signed-in actor, started, by its id.
     */
    private function startedPlan(): string
    {
        $planId = $this->domain(PlansApi::class)->create(CreatePlanData::from([
            'title' => 'Dock',
            'brief' => 'Cards.',
        ]))->id;

        $this->domain(PlansApi::class)->update($planId, UpdatePlanData::from(['status' => PlanStatus::Started]));

        return $planId;
    }
}
