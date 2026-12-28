<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Pages;

use App\Engine\Records\RecordReference;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Http\Pages\ChatPlansPage;
use Domain\Plans\Models\Plan;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatPlansPage::class)]
final class ChatPlansPageTest extends EngineTestCase
{
    use SeedsInbox;

    public function test_the_tab_lists_the_docked_plans_each_opening_in_the_panel(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $panelAddress = route('chats.plans.show', [
            'inbox' => $chatId,
            'record' => $recordId,
        ], absolute: false);

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', ChildScreen::of(ChatPlansPage::class)->key)
            ->has('items.items', 1)
            ->where('items.items.0.href', $panelAddress)
            ->where('items.items.0.group.key', PlanStatus::Draft->value)
            ->has('items.items.0.line')
            ->where('dock.items.0.card.href', $panelAddress)
            ->where('dock.items.0.card.contextMenu', null));
    }

    public function test_a_completed_plan_stays_in_the_tab_after_its_card_left_the_dock(): void
    {
        [$chatId, $recordId] = $this->dockedChat();

        $this->dispatch(new UpdatePlanCommand($recordId, UpdatePlanData::new(status: PlanStatus::Completed)));

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('items.items.0.key', $recordId)
            ->where('items.items.0.group.isFolded', true)
            ->where('items.items.0.hasEnded', true));
    }

    public function test_the_tab_is_empty_for_a_chat_without_docked_plans(): void
    {
        $chatId = $this->openInbox('Talk', [$this->actor()])->id;

        $this->get(route('chats.plans', ['inbox' => $chatId]))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('items.items', 0));
    }

    /**
     * A chat of the signed-in user with a plan docked in it; gives the chat's id and the id of its record.
     *
     * @return array{string, string}
     */
    private function dockedChat(): array
    {
        $user = $this->actor();
        $chatId = $this->openInbox('Talk', [$user])->id;

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Roadmap', brief: 'All of it.')));

        $this->domain(ChatApi::class)->dockRecord($chatId, RecordReference::to(Plan::class, $plan->id));

        return [$chatId, $plan->id];
    }
}
