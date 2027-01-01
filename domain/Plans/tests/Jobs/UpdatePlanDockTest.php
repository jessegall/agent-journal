<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Jobs;

use Domain\Chat\Commands\UndockItem\UndockItemCommand;
use Domain\Chat\Commands\UpdateDockItem\UpdateDockItemCommand;
use Domain\Chat\Data\DockItemPinData;
use Domain\Chat\Data\UndockItemData;
use Domain\Chat\Data\UpdateDockItemData;
use Domain\Chat\Models\DockItem;
use Domain\Chat\Tests\Support\SeedsDockItems;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Jobs\UpdatePlanDock;
use Domain\Plans\Tests\Support\StartsPlans;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdatePlanDock::class)]
final class UpdatePlanDockTest extends EngineTestCase
{
    use SeedsDockItems;
    use StartsPlans;

    public function test_a_started_plan_shows_in_the_chat_of_its_agent_and_a_rename_elsewhere_docks_nothing(): void
    {
        $firstChatId = $this->workingChat();

        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $this->startPlan($planId);

        $secondChatId = $this->dockChat();

        $this->workInRun($this->current()->actor(), $secondChatId);
        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(title: 'Floating dock')));

        $this->assertSame(1, DockItem::query()->openIn($firstChatId)->count());
        $this->assertSame(0, DockItem::query()->openIn($secondChatId)->count());
    }

    public function test_a_completed_plan_leaves_the_dock_also_when_pinned(): void
    {
        $inboxId = $this->workingChat();
        $planId = $this->startedPlan();
        $item = DockItem::query()->openIn($inboxId)->option()->get();

        $this->dispatch(
            new UpdateDockItemCommand(
                $inboxId,
                $item->id,
                UpdateDockItemData::new(1, DockItemPinData::from(['isPinned' => true])),
            ),
        );

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(status: PlanStatus::Completed)));

        $this->assertSame(0, DockItem::query()->openIn($inboxId)->count());
    }

    public function test_a_cancelled_plan_leaves_the_dock(): void
    {
        $chatId = $this->workingChat();
        $planId = $this->startedPlan();

        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::new(status: PlanStatus::Cancelled)));

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());
    }

    public function test_a_plan_that_awaits_approval_again_comes_back_after_its_card_was_closed(): void
    {
        $chatId = $this->workingChat();
        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $this->moveTo($planId, PlanStatus::AwaitingApproval);

        $item = DockItem::query()->openIn($chatId)->option()->get();

        $this->dispatch(new UndockItemCommand($chatId, $item->id, UndockItemData::new($item->version)));
        $this->moveTo($planId, PlanStatus::Draft);

        $this->assertSame(0, DockItem::query()->openIn($chatId)->count());

        $this->moveTo($planId, PlanStatus::AwaitingApproval);

        $this->assertTrue(DockItem::query()->openIn($chatId)->option()->get()->is_waiting);
    }

    /**
     * Gives the plan another status.
     */
    private function moveTo(string $planId, PlanStatus $status): void
    {
        $this->dispatch(new UpdatePlanCommand($planId, UpdatePlanData::fromPlanStatus($status)));
    }

    /**
     * A plan of the signed-in actor, started, by its id.
     */
    private function startedPlan(): string
    {
        $planId = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Dock', brief: 'Cards.')))->id;

        $this->startPlan($planId);

        return $planId;
    }
}
